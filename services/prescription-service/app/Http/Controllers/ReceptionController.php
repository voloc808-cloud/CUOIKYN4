<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientReceptionRequest;
use App\Models\PatientReception;
use App\Services\PatientReceptionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Pims\Common\Http\ApiResponse;

final class ReceptionController extends Controller
{
    public function __construct(private readonly PatientReceptionService $service)
    {
    }

    public function index(Request $request)
    {
        $filters = validator($request->all(), [
            'status' => ['nullable', Rule::in(PatientReception::STATUSES)],
            'search' => ['nullable', 'string', 'max:150'],
            'specialty_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();
        $user = $request->attributes->get('auth_user');

        return ApiResponse::success($this->service->list($user->role_code, (int) $user->id, $filters));
    }
    public function lookupPatient(Request $request)
    {
        $data = validator($request->all(), ['citizen_id' => ['nullable', 'regex:/^\d{12}$/'], 'patient_code' => ['nullable', 'string', 'max:30']])->validate();
        return ApiResponse::success($this->service->lookupPatient($data['citizen_id'] ?? null, $data['patient_code'] ?? null));
    }

    public function show(int $id, Request $request)
    {
        $user = $request->attributes->get('auth_user');

        return ApiResponse::success($this->service->show($id, $user->role_code, (int) $user->id));
    }

    public function store(Request $request, PatientReceptionRequest $validated)
    {
        $user = $request->attributes->get('auth_user');

        return ApiResponse::success(
            $this->service->create($validated->validate($request), (int) $user->id),
            'Tiếp nhận bệnh nhân thành công',
            201
        );
    }

    public function cancel(int $id)
    {
        return ApiResponse::success($this->service->cancel($id), 'Đã hủy phiếu tiếp nhận');
    }

    public function correctCitizenId(int $id, Request $request)
    {
        $data = validator($request->all(), ['citizen_id' => ['required', 'regex:/^\d{12}$/'], 'reason' => ['required', 'string', 'min:5', 'max:1000']])->validate();
        $user = $request->attributes->get('auth_user');
        return ApiResponse::success($this->service->correctCitizenId($id, (int) $user->id, $data['citizen_id'], $data['reason']), 'Đã cập nhật CCCD và lưu nhật ký thay đổi');
    }

    public function start(int $id, Request $request)
    {
        $user = $request->attributes->get('auth_user');

        return ApiResponse::success($this->service->start($id, (int) $user->id), 'Đã bắt đầu khám');
    }

    public function completeWithoutPrescription(int $id, Request $request)
    {
        $data = validator($request->all(), [
            'diagnosis' => ['required', 'string', 'max:1000'],
            'medical_advice' => ['nullable', 'string', 'max:2000'],
            'items' => ['prohibited'],
        ])->validate();
        $user = $request->attributes->get('auth_user');
        $reception = $this->service->complete($id, (int) $user->id, $data['diagnosis'], $data['medical_advice'] ?? null);

        return ApiResponse::success(
            $reception->only(['id', 'patient_id', 'status', 'completed_at']),
            'Đã hoàn tất khám không kê thuốc.'
        );
    }
}
