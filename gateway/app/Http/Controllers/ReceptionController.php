<?php

namespace App\Http\Controllers;

use App\Clients\AuthClient;
use App\Clients\PrescriptionClient;
use App\Exceptions\ServiceApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pims\Common\Exceptions\ServiceUnavailableException;

final class ReceptionController extends Controller
{
    public function __construct(
        private readonly AuthClient $auth,
        private readonly PrescriptionClient $prescriptions
    ) {
    }

    public function index(Request $request)
    {
        try {
            $filters = $request->validate([
                'status' => ['nullable', 'in:WAITING,IN_PROGRESS,DONE,CANCELLED'],
                'search' => ['nullable', 'string', 'max:150'],
                'specialty_id' => ['nullable', 'integer', 'min:1'],
                'page' => ['nullable', 'integer', 'min:1'],
            ]);
            $query = array_filter([
                'status' => $filters['status'] ?? null,
                'search' => $filters['search'] ?? null,
                'specialty_id' => $filters['specialty_id'] ?? null,
                'page' => $filters['page'] ?? 1,
            ], static fn ($value): bool => $value !== null && $value !== '');

            return view('receptions.index', [
                'receptions' => $this->prescriptions->receptions($this->token($request), $query),
                'specialties' => $request->session()->get('pims_user.role_code') === 'DOCTOR'
                    ? []
                    : $this->auth->specialties($this->token($request)),
            ]);
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function create(Request $request)
    {
        try {
            $lookup = null;
            if ($request->filled('citizen_id') || $request->filled('patient_code')) {
                $lookup = $this->prescriptions->lookupPatient($this->token($request), array_filter(['citizen_id' => $request->query('citizen_id'), 'patient_code' => $request->query('patient_code')]));
            }
            return view('receptions.create', [
                'specialties' => $this->auth->specialties($this->token($request)),
                'doctors' => $this->auth->doctors($this->token($request)), 'lookup' => $lookup,
            ]);
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function store(Request $request)
    {
        $hasInsurance = $request->boolean('has_insurance');
        $data = $request->validate([
            'patient_name' => ['required', 'string', 'max:150'],
            'patient_code' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:MALE,FEMALE,OTHER'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:300'],
            'citizen_id' => ['required', 'string', 'regex:/^\d{12}$/'],
            'has_insurance' => ['required', 'boolean'],
            'insurance_card_no' => $hasInsurance ? ['required', 'string', 'max:30'] : ['exclude'],
            'insurance_benefit_percent' => $hasInsurance ? ['required', 'integer', 'in:80,95,100'] : ['exclude'],
            'initial_symptoms' => ['nullable', 'string', 'max:5000'],
            'specialty_id' => ['required', 'integer', 'min:1'],
            'assigned_doctor_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $token = (string) $request->session()->get('pims_token');
            $doctors = $this->auth->doctors($token, (int) $data['specialty_id']);
            $doctor = collect($doctors)->first(fn (array $item): bool => (int) ($item['id'] ?? 0) === (int) $data['assigned_doctor_id']);

            if (!$doctor || (int) ($doctor['specialty_id'] ?? 0) !== (int) $data['specialty_id']) {
                return response()->json([
                    'message' => 'Bác sĩ không hoạt động hoặc không thuộc chuyên khoa đã chọn. Hãy tải lại danh sách bác sĩ.',
                ], 422);
            }

            $internalKey = (string) env('INTERNAL_API_KEY');
            if ($internalKey === '') {
                return response()->json(['message' => 'Cấu hình kết nối dịch vụ nội bộ chưa sẵn sàng.'], 503);
            }
            $assignment = [
                'specialty_id' => (int) $doctor['specialty_id'],
                'specialty_name' => (string) ($doctor['specialty']['name'] ?? ''),
                'assigned_doctor_id' => (int) $doctor['id'],
                'assigned_doctor_name' => (string) ($doctor['name'] ?? ''),
            ];
            $encodedAssignment = base64_encode(json_encode($assignment, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $data['assignment_proof'] = $encodedAssignment.'.'.hash_hmac('sha256', $encodedAssignment, $internalKey);
            unset($data['specialty_id'], $data['assigned_doctor_id']);
            $reception = $this->prescriptions->createReception($token, $data);

            if ($request->expectsJson()) {
                return response()->json(['data' => $reception], 201);
            }

            return redirect()->route('receptions.queue')->with('success', 'Đã tiếp nhận bệnh nhân và chuyển phiếu vào hàng chờ bác sĩ.');
        } catch (ServiceApiException $exception) {
            if (!$request->expectsJson()) {
                return back()->withInput()->with('error', $exception->getMessage());
            }
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors,
            ], $exception->statusCode);
        } catch (ServiceUnavailableException) {
            if (!$request->expectsJson()) {
                return back()->withInput()->with('error', 'Dịch vụ tiếp nhận hiện chưa sẵn sàng. Vui lòng thử lại sau.');
            }
            return response()->json(['message' => 'Dịch vụ tiếp nhận hiện chưa sẵn sàng. Vui lòng thử lại sau.'], 503);
        }
    }

    public function start(Request $request, int $id)
    {
        try {
            $this->prescriptions->startReception($this->token($request), $id);

            return redirect()->route('receptions.queue', ['status' => 'IN_PROGRESS'])->with('success', 'Đã bắt đầu khám. Phiếu được lưu trong hàng chờ của bạn để tiếp tục.');
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function completeWithoutPrescription(Request $request, int $id)
    {
        $data = $request->validate([
            'diagnosis' => ['required', 'string', 'max:1000'],
            'medical_advice' => ['nullable', 'string', 'max:2000'],
            'items' => ['prohibited'],
        ], [
            'diagnosis.required' => 'Vui lòng nhập chẩn đoán trước khi hoàn tất khám.',
            'diagnosis.max' => 'Chẩn đoán không được vượt quá 1.000 ký tự.',
            'medical_advice.max' => 'Lời dặn không được vượt quá 2.000 ký tự.',
            'items.prohibited' => 'Hãy xóa các dòng thuốc trước khi hoàn tất không kê thuốc.',
        ]);

        try {
            $visit = $this->prescriptions->completeWithoutPrescription($this->token($request), $id, $data);
            $redirect = !empty($visit['patient_id'])
                ? redirect()->route('patients.history', $visit['patient_id'])
                : redirect()->route('receptions.queue', ['status' => 'DONE']);

            return $redirect->with('success', 'Đã hoàn tất khám không kê thuốc. Kết quả đã lưu trong lịch sử bệnh nhân.');
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function cancel(Request $request, int $id)
    {
        try {
            $this->prescriptions->cancelReception($this->token($request), $id);

            return redirect()->route('receptions.queue')->with('success', 'Đã hủy phiếu tiếp nhận.');
        } catch (ServiceApiException|ServiceUnavailableException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
    public function correctCitizenId(Request $request, int $id)
    {
        $data = $request->validate(['citizen_id' => ['required', 'regex:/^\d{12}$/'], 'reason' => ['required', 'string', 'min:5', 'max:1000']]);
        try { $this->prescriptions->correctCitizenId($this->token($request), $id, $data); return redirect()->route('receptions.queue')->with('success', 'Đã sửa CCCD và lưu người sửa, thời gian, lý do.'); }
        catch (ServiceApiException|ServiceUnavailableException $exception) { return back()->withInput()->with('error', $exception->getMessage()); }
    }

    private function token(Request $request): string
    {
        return (string) $request->session()->get('pims_token');
    }
}
