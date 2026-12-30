<?php

namespace App\Services;

use App\Clients\CatalogClient;
use App\Exceptions\BusinessException;
use App\Models\Patient;
use App\Models\PatientReception;
use App\Models\Prescription;

final class PatientHistoryService
{
    public function __construct(private readonly CatalogClient $catalog)
    {
    }

    public function history(int $patientId, int $doctorId, string $token): array
    {
        $isAssignedDoctor = PatientReception::query()
            ->where('patient_id', $patientId)
            ->where('assigned_doctor_id', $doctorId)
            ->exists();
        if (!$isAssignedDoctor) {
            throw new BusinessException('Bạn không được xem lịch sử của bệnh nhân chưa được phân cho mình', 'FORBIDDEN', 403);
        }

        $patient = Patient::query()->findOrFail($patientId);
        $receptions = PatientReception::query()
            ->where('patient_id', $patientId)
            ->latest()
            ->limit(20)
            ->get(['id', 'reception_code', 'specialty_name', 'assigned_doctor_name', 'status', 'initial_symptoms', 'created_at']);
        $prescriptions = Prescription::query()
            ->with('details')
            ->where('patient_id', $patientId)
            ->latest()
            ->limit(20)
            ->get(['id', 'patient_id', 'reception_id', 'prescription_code', 'diagnosis', 'status', 'created_at']);

        $medicineCache = [];
        foreach ($prescriptions as $prescription) {
            foreach ($prescription->details as $detail) {
                $medicineId = (int) $detail->medicine_id;
                $medicineCache[$medicineId] ??= $this->catalog->medicine($medicineId, $token);
                $detail->setAttribute('medicine', $medicineCache[$medicineId]);
            }
        }

        return [
            'patient' => [
                'id' => (int) $patient->id,
                'patient_code' => $patient->patient_code,
                'patient_name' => $patient->patient_name,
                'date_of_birth' => $patient->date_of_birth?->format('Y-m-d'),
                'gender' => $patient->gender,
            ],
            'receptions' => $receptions,
            'prescriptions' => $prescriptions,
        ];
    }
}
