<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\PatientReception;
use App\Models\Patient;
use App\Models\CitizenIdChangeLog;
use App\Repositories\PatientReceptionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PatientReceptionService
{
    public function __construct(
        private readonly PatientReceptionRepository $receptions,
        private readonly ReceptionAssignmentProof $assignmentProof
    ) {
    }

    public function list(string $role, int $userId, array $filters): LengthAwarePaginator
    {
        return $this->receptions->paginate($role, $userId, $filters);
    }

    public function lookupPatient(?string $citizenId, ?string $patientCode): ?Patient
    {
        if (!$citizenId && !$patientCode) return null;
        return Patient::query()->when($citizenId, fn ($q) => $q->where('citizen_id', $citizenId))->when(!$citizenId && $patientCode, fn ($q) => $q->where('patient_code', $patientCode))->first();
    }

    public function show(int $id, string $role, int $userId): PatientReception
    {
        $reception = $this->receptions->findOrFail($id);
        $this->assertAssignedDoctorCanAccess($reception, $role, $userId);

        return $reception;
    }

    public function create(array $data, int $receivedBy): PatientReception
    {
        $assignment = $this->assignmentProof->verify((string) $data['assignment_proof']);
        unset($data['assignment_proof']);
        $data = array_merge($data, $assignment);

        if (empty($data['has_insurance'])) {
            $data['insurance_card_no'] = null;
            $data['insurance_benefit_percent'] = 0;
        }

        return DB::transaction(function () use ($data, $receivedBy): PatientReception {
            $patient = Patient::query()->where('citizen_id', $data['citizen_id'])->lockForUpdate()->first();
            $patientAttributes = [
                'patient_name' => $data['patient_name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ];

            if ($patient === null) {
                $patient = Patient::query()->create(array_merge($patientAttributes, [
                    'patient_code' => $this->newPatientCode(),
                    'citizen_id' => $data['citizen_id'],
                ]));
            } else {
                $patient->update($patientAttributes);
            }

            $data['patient_id'] = (int) $patient->id;
            $data['patient_code'] = (string) $patient->patient_code;
            $data['reception_code'] = $this->newReceptionCode();
            $data['received_by'] = $receivedBy;
            $data['status'] = PatientReception::WAITING;

            return PatientReception::query()->create($data);
        });
    }

    public function cancel(int $id): PatientReception
    {
        return DB::transaction(function () use ($id): PatientReception {
            $reception = PatientReception::query()->lockForUpdate()->findOrFail($id);
            if ($reception->status !== PatientReception::WAITING) {
                throw new BusinessException('Chỉ phiếu đang chờ khám mới được hủy', 'RECEPTION_NOT_CANCELLABLE', 409);
            }

            $reception->update(['status' => PatientReception::CANCELLED]);

            return $reception->refresh();
        });
    }

    public function correctCitizenId(int $id, int $staffId, string $newCitizenId, string $reason): PatientReception
    {
        return DB::transaction(function () use ($id, $staffId, $newCitizenId, $reason): PatientReception {
            $reception = PatientReception::query()->lockForUpdate()->findOrFail($id);
            if ($reception->status !== PatientReception::WAITING || (int) $reception->received_by !== $staffId) {
                throw new BusinessException('Chỉ người tiếp nhận mới được sửa CCCD khi phiếu đang chờ khám', 'FORBIDDEN', 403);
            }
            $old = (string) $reception->citizen_id;
            if ($old === $newCitizenId) throw new BusinessException('CCCD mới trùng CCCD hiện tại', 'SAME_CITIZEN_ID', 422);
            $patient = Patient::query()->where('citizen_id', $newCitizenId)->lockForUpdate()->first();
            if ($patient === null) {
                $patient = Patient::query()->create(['patient_code' => $this->newPatientCode(), 'citizen_id' => $newCitizenId, 'patient_name' => $reception->patient_name, 'date_of_birth' => $reception->date_of_birth, 'gender' => $reception->gender, 'phone' => $reception->phone, 'address' => $reception->address]);
            }
            $reception->update(['citizen_id' => $newCitizenId, 'patient_id' => $patient->id, 'patient_code' => $patient->patient_code]);
            CitizenIdChangeLog::create(['reception_id' => $id, 'old_citizen_id' => $old, 'new_citizen_id' => $newCitizenId, 'reason' => $reason, 'changed_by' => $staffId, 'changed_at' => Carbon::now()]);
            return $reception->refresh();
        });
    }

    public function start(int $id, int $doctorId): PatientReception
    {
        return DB::transaction(function () use ($id, $doctorId): PatientReception {
            $reception = PatientReception::query()->lockForUpdate()->findOrFail($id);
            if ((int) $reception->assigned_doctor_id !== $doctorId) {
                throw new BusinessException('Bạn không được khám phiếu đã phân cho bác sĩ khác', 'FORBIDDEN', 403);
            }
            if ($reception->status === PatientReception::IN_PROGRESS) {
                return $reception;
            }
            if ($reception->status !== PatientReception::WAITING) {
                throw new BusinessException('Chỉ phiếu đang chờ khám mới được bắt đầu khám', 'RECEPTION_NOT_STARTABLE', 409);
            }

            $reception->update(['status' => PatientReception::IN_PROGRESS]);

            return $reception->refresh();
        });
    }

    public function complete(int $id, int $doctorId, string $diagnosis, ?string $medicalAdvice): PatientReception
    {
        return DB::transaction(function () use ($id, $doctorId, $diagnosis, $medicalAdvice): PatientReception {
            $reception = PatientReception::query()->lockForUpdate()->findOrFail($id);
            $this->assertAssignedDoctorCanAccess($reception, 'DOCTOR', $doctorId);
            if ($reception->status !== PatientReception::IN_PROGRESS || $reception->prescription()->exists()) {
                throw new BusinessException('Chỉ có thể hoàn tất phiếu đang khám và chưa có đơn thuốc.', 'RECEPTION_NOT_COMPLETABLE', 409);
            }

            $reception->diagnosis = trim($diagnosis);
            $reception->medical_advice = $medicalAdvice !== null ? trim($medicalAdvice) : null;
            $reception->completed_at = Carbon::now();
            $reception->status = PatientReception::DONE;
            $reception->save();

            return $reception;
        });
    }

    private function assertAssignedDoctorCanAccess(PatientReception $reception, string $role, int $userId): void
    {
        if ($role === 'DOCTOR' && (int) $reception->assigned_doctor_id !== $userId) {
            throw new BusinessException('Bạn không được xem phiếu tiếp nhận này', 'FORBIDDEN', 403);
        }
    }

    private function newReceptionCode(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = 'TN-'.Carbon::now()->format('YmdHis').'-'.random_int(100, 999);
            if (!PatientReception::query()->where('reception_code', $code)->exists()) {
                return $code;
            }
        }

        throw new BusinessException('Không tạo được mã tiếp nhận, vui lòng thử lại', 'RECEPTION_CODE_GENERATION_FAILED', 503);
    }

    private function newPatientCode(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = 'BN-'.Carbon::now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
            if (!Patient::query()->where('patient_code', $code)->exists()) {
                return $code;
            }
        }

        throw new BusinessException('Không tạo được mã bệnh nhân, vui lòng thử lại', 'PATIENT_CODE_GENERATION_FAILED', 503);
    }
}
