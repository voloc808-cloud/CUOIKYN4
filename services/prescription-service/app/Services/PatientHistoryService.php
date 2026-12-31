<?php

namespace App\Services;

use App\Clients\CatalogClient;
use App\Exceptions\BusinessException;
use App\Models\Patient;
use App\Models\PatientReception;
use App\Models\Prescription;
use Pims\Common\Exceptions\ServiceUnavailableException;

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
            ->with('prescription:id,reception_id,prescription_code,diagnosis')
            ->where('patient_id', $patientId)
            ->latest()
            ->orderByDesc('id')
            ->limit(20)
            ->get([
                'id', 'reception_code', 'specialty_name', 'assigned_doctor_name', 'status',
                'initial_symptoms', 'diagnosis', 'medical_advice', 'created_at', 'completed_at',
            ]);
        foreach ($receptions as $visit) {
            // Older visits stored the diagnosis only on the linked prescription.
            $visit->diagnosis ??= $visit->prescription?->diagnosis;
            $visit->prescription_code = $visit->prescription?->prescription_code;
            $visit->unsetRelation('prescription')->makeVisible(['diagnosis', 'medical_advice']);
        }

        $prescriptions = Prescription::query()
            ->with('details')
            ->where('patient_id', $patientId)
            ->latest()
            ->limit(20)
            ->get(['id', 'patient_id', 'reception_id', 'prescription_code', 'diagnosis', 'status', 'created_at']);

        $medicineCache = [];
        $catalogAvailable = true;
        foreach ($prescriptions as $prescription) {
            foreach ($prescription->details as $detail) {
                $medicineId = (int) $detail->medicine_id;
                // A missing medicine or an unavailable catalog must not hide visit notes.
                if ($catalogAvailable && !array_key_exists($medicineId, $medicineCache)) {
                    try {
                        $medicineCache[$medicineId] = $this->catalog->medicine($medicineId, $token);
                    } catch (ServiceUnavailableException) {
                        $catalogAvailable = false;
                    } catch (BusinessException $e) {
                        if ($e->errorCode !== 'MEDICINE_NOT_FOUND') {
                            throw $e;
                        }
                        $medicineCache[$medicineId] = null;
                    }
                }
                $detail->setAttribute('medicine', $medicineCache[$medicineId] ?? null);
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
