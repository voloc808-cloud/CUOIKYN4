<?php

namespace Tests\Feature;

use Tests\TestCase;

final class VisitCompletionTest extends TestCase
{
    private const URL = '/phieu-tiep-nhan/42/hoan-tat-khong-ke-thuoc';
    private const DOCTOR = ['id' => 1, 'role_code' => 'DOCTOR', 'name' => 'Bác sĩ mẫu'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withViewErrors([]);
    }

    public function test_only_doctors_can_submit_and_medicine_lines_are_never_silently_discarded(): void
    {
        $this->withSession(['pims_token' => 'test', 'pims_user' => ['role_code' => 'MEDICAL_STAFF']])
            ->post(self::URL, ['diagnosis' => 'Mẫu'])->assertForbidden();
        $this->withSession(['pims_token' => 'test', 'pims_user' => self::DOCTOR])
            ->post(self::URL, ['items' => [['medicine_id' => 1]], 'diagnosis' => ' ', 'medical_advice' => str_repeat('x', 2001)])
            ->assertSessionHasErrors(['diagnosis', 'medical_advice', 'items']);
    }

    public function test_visit_form_starts_without_drugs_and_does_not_copy_symptoms_into_diagnosis(): void
    {
        $visit = [
            'id' => 42, 'patient_id' => 4, 'reception_code' => 'TN-42', 'patient_name' => 'Mẫu',
            'patient_code' => 'BN-04', 'specialty_name' => 'Nội', 'assigned_doctor_name' => 'Bác sĩ mẫu',
            'date_of_birth' => null, 'gender' => null, 'citizen_id' => '000000000001', 'phone' => null,
            'address' => null, 'has_insurance' => false, 'initial_symptoms' => 'Triệu chứng đầu vào',
        ];
        $view = $this->view('prescriptions.from-reception', [
            'currentUser' => self::DOCTOR, 'reception' => $visit, 'medicines' => [],
        ]);
        $view->assertSee(self::URL)->assertSee('Hoàn tất không kê thuốc')
            ->assertSee('name="medical_advice"', false)->assertSee('name="diagnosis"', false);
        self::assertSame(1, substr_count((string) $view, $visit['initial_symptoms']));
        self::assertMatchesRegularExpression('/id="reception-items">\s*<\/div>/', (string) $view);
    }

    public function test_history_shows_escaped_diagnosis_and_advice_for_a_visit_without_prescription(): void
    {
        $this->view('patients.history', ['currentUser' => self::DOCTOR, 'history' => [
            'patient' => ['patient_code' => 'BN-04', 'patient_name' => 'Mẫu', 'date_of_birth' => null, 'gender' => null],
            'receptions' => [[
                'reception_code' => 'TN-42', 'specialty_name' => 'Nội', 'assigned_doctor_name' => 'Bác sĩ mẫu',
                'created_at' => '2026-12-31 09:00:00', 'completed_at' => '2026-12-31 09:20:00', 'status' => 'DONE',
                'initial_symptoms' => null, 'diagnosis' => 'Kết luận mẫu', 'medical_advice' => 'Lời dặn <mẫu>',
                'prescription_code' => null,
            ]],
            'prescriptions' => [],
        ]])->assertSee('Kết luận mẫu')->assertSee('Lời dặn <mẫu>')->assertSee('Không kê thuốc')
            ->assertSee('31/12/2026 09:20')->assertDontSee('<mẫu>', false);
    }
}
