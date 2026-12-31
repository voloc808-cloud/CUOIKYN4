<?php

namespace Tests\Feature;

use App\Clients\CatalogClient;
use App\Exceptions\BusinessException;
use App\Models\Patient;
use App\Models\PatientReception;
use App\Models\Prescription;
use App\Services\PatientHistoryService;
use App\Services\PatientReceptionService;
use App\Services\PrescriptionService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pims\Common\Http\Middleware\VerifyJwt;
use Tests\TestCase;

final class VisitCompletionTest extends TestCase
{
    private PatientReception $visit;
    private const NOTES = ['diagnosis' => 'Kết luận thử nghiệm', 'medical_advice' => "Dòng thứ nhất\nDòng thứ hai"];
    private const ITEM = ['medicine_id' => 1, 'quantity' => 2, 'instructions' => 'Hướng dẫn mẫu'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['config']->set('database.connections.visits_test', ['driver' => 'sqlite', 'database' => ':memory:']);
        DB::setDefaultConnection('visits_test');
        foreach (glob(database_path('migrations/*.php')) as $migration) {
            (require $migration)->up();
        }
        $patient = Patient::create(['patient_name' => 'Bệnh nhân mẫu', 'patient_code' => 'BN-01', 'citizen_id' => '000000000001']);
        $this->visit = PatientReception::create([
            'patient_id' => $patient->id, 'patient_name' => $patient->patient_name, 'citizen_id' => $patient->citizen_id,
            'patient_code' => $patient->patient_code, 'reception_code' => 'TN-01', 'received_by' => 1,
            'assigned_doctor_id' => 2, 'assigned_doctor_name' => 'Bác sĩ mẫu', 'specialty_id' => 1,
            'specialty_name' => 'Nội', 'status' => PatientReception::IN_PROGRESS, 'initial_symptoms' => 'Triệu chứng ban đầu',
        ]);
        $this->app->instance(VerifyJwt::class, new class {
            public function handle($request, $next)
            {
                $request->attributes->set('auth_user', (object) ['id' => 2, 'role_code' => 'DOCTOR']);
                return $next($request);
            }
        });
        $this->app->instance(CatalogClient::class, new CatalogClient(new Client(['handler' => new MockHandler([
            new Response(200, [], '{"data":{"id":1,"name":"Thuoc mau"}}'),
            new Response(200, [], '{"data":{"id":1,"name":"Thuoc mau"}}'),
        ])])));
    }

    private function complete(array $data): void
    {
        $this->json('POST', "/internal/v1/receptions/{$this->visit->id}/complete-without-prescription", $data, [
            'X-Internal-Key' => env('INTERNAL_API_KEY'),
        ]);
    }

    private function history(): array
    {
        return $this->app->make(PatientHistoryService::class)->history($this->visit->patient_id, 2, 'test');
    }

    public function test_completion_saves_notes_in_history_without_creating_prescription_or_payment(): void
    {
        $this->complete(self::NOTES);
        $this->assertResponseStatus(200);
        $history = $this->history();
        $record = $history['receptions']->first()->toArray();
        self::assertSame('DONE', $record['status']);
        self::assertNotNull($record['completed_at']);
        self::assertSame(self::NOTES['diagnosis'], $record['diagnosis']);
        self::assertSame(self::NOTES['medical_advice'], $record['medical_advice']);
        self::assertSame('Triệu chứng ban đầu', $record['initial_symptoms']);
        self::assertNull($record['prescription_code']);
        self::assertCount(0, $history['prescriptions']);
        self::assertSame(0, DB::table('prescription_payments')->count());
        self::assertArrayNotHasKey('medical_advice', $this->visit->refresh()->toArray());
        self::assertArrayNotHasKey('diagnosis', $this->visit->toArray());

        $this->complete(['diagnosis' => 'Ghi đè']);
        $this->assertResponseStatus(409);
        self::assertSame(self::NOTES['diagnosis'], $this->visit->refresh()->diagnosis);
        $this->json('POST', '/api/v1/prescriptions', self::NOTES + [
            'reception_id' => $this->visit->id, 'patient_name' => 'Mẫu', 'items' => [self::ITEM],
        ]);
        $this->assertResponseStatus(409);
        self::assertSame(0, Prescription::count());
    }

    public function test_invalid_notes_or_medicine_lines_do_not_close_visit(): void
    {
        foreach ([['diagnosis' => '   '], ['diagnosis' => str_repeat('a', 1001)],
            ['medical_advice' => str_repeat('a', 2001)] + self::NOTES, self::NOTES + ['items' => [self::ITEM]]] as $data) {
            $this->complete($data);
            $this->assertResponseStatus(422);
        }
        $this->json('POST', '/api/v1/prescriptions', self::NOTES + [
            'reception_id' => $this->visit->id, 'patient_name' => 'Mẫu', 'items' => [],
        ]);
        $this->assertResponseStatus(422);
        self::assertSame('IN_PROGRESS', $this->visit->refresh()->status);
        self::assertNull($this->visit->completed_at);
    }

    public function test_a_linked_order_requires_diagnosis_but_direct_prescribing_is_unchanged(): void
    {
        $order = ['patient_name' => 'Mẫu', 'items' => [self::ITEM]];
        $this->json('POST', '/api/v1/prescriptions', $order + ['reception_id' => $this->visit->id]);
        $this->assertResponseStatus(422);
        $this->json('POST', '/api/v1/prescriptions', $order);
        $this->assertResponseStatus(201);
        self::assertNull(Prescription::firstOrFail()->reception_id);
        self::assertSame('IN_PROGRESS', $this->visit->refresh()->status);
    }

    public function test_visit_with_no_advice_is_saved_and_a_missing_internal_key_is_rejected(): void
    {
        $this->json('POST', "/internal/v1/receptions/{$this->visit->id}/complete-without-prescription", self::NOTES);
        $this->assertResponseStatus(401);
        $this->complete(['diagnosis' => self::NOTES['diagnosis']]);
        $this->assertResponseStatus(200);
        self::assertNull($this->visit->refresh()->medical_advice);
        self::assertSame('DONE', $this->visit->status);
    }

    public function test_only_assigned_doctor_and_active_visit_are_allowed(): void
    {
        $this->visit->update(['assigned_doctor_id' => 3]);
        $this->complete(self::NOTES);
        $this->assertResponseStatus(403);
        foreach (['WAITING', 'CANCELLED', 'DONE'] as $status) {
            $this->visit->update(['assigned_doctor_id' => 2, 'status' => $status]);
            $this->complete(self::NOTES);
            $this->assertResponseStatus(409);
            self::assertNull($this->visit->refresh()->diagnosis);
        }
        $this->expectException(BusinessException::class);
        $this->app->make(PatientHistoryService::class)->history($this->visit->patient_id, 99, 'test');
    }

    public function test_prescribed_visit_also_records_advice_and_preserves_the_order(): void
    {
        $this->json('POST', '/api/v1/prescriptions', self::NOTES + [
            'reception_id' => $this->visit->id, 'patient_name' => 'Mẫu', 'items' => [self::ITEM],
        ]);
        $this->assertResponseStatus(201);
        $history = $this->history();
        $record = $history['receptions']->first();
        $order = $history['prescriptions']->first();
        self::assertSame('DONE', $record->status);
        self::assertSame('NEW', $order->status);
        self::assertSame($order->prescription_code, $record->prescription_code);
        self::assertSame(self::NOTES['diagnosis'], $order->diagnosis);
        self::assertSame($order->diagnosis, $record->diagnosis);
        self::assertSame(self::NOTES['medical_advice'], $record->medical_advice);
        self::assertCount(1, $order->details);
        $this->complete(self::NOTES);
        $this->assertResponseStatus(409);
    }

    public function test_failed_prescription_rolls_back_visit(): void
    {
        DB::statement("CREATE TRIGGER fail_order BEFORE INSERT ON prescriptions BEGIN SELECT RAISE(ABORT, 'test'); END");
        try {
            $this->app->make(PrescriptionService::class)->create(self::NOTES + [
                'reception_id' => $this->visit->id, 'items' => [self::ITEM],
            ], 2, 'test');
            self::fail('Expected an insert error');
        } catch (QueryException $e) {
            self::assertStringContainsString('test', $e->getMessage());
        }
        self::assertSame('IN_PROGRESS', $this->visit->refresh()->status);
        self::assertNull($this->visit->diagnosis);
        self::assertNull($this->visit->completed_at);
    }

    public function test_previous_diagnosis_is_kept_separate_from_a_new_visit_without_medicine(): void
    {
        $older = $this->visit->replicate();
        $older->reception_code = 'TN-OLD';
        $older->status = 'DONE';
        $older->save();
        Prescription::create([
            'patient_id' => $older->patient_id, 'patient_name' => $older->patient_name, 'doctor_id' => 2,
            'reception_id' => $older->id, 'prescription_code' => 'DT-OLD', 'diagnosis' => 'Kết luận cũ',
        ]);
        $this->app->make(PatientReceptionService::class)->complete($this->visit->id, 2, 'Kết luận mới', null);
        $done = $this->app->make(PatientReceptionService::class)->list('DOCTOR', 2, ['status' => 'DONE']);
        self::assertSame(2, $done->total());
        $visits = $this->history()['receptions']->keyBy('id');
        self::assertSame('Kết luận cũ', $visits[$older->id]->diagnosis);
        self::assertSame('Kết luận mới', $visits[$this->visit->id]->diagnosis);
        self::assertNull($visits[$this->visit->id]->medical_advice);
        self::assertNull($visits[$this->visit->id]->prescription_code);
    }
}
