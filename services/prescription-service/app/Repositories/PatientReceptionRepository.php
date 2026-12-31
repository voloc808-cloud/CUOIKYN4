<?php

namespace App\Repositories;

use App\Models\PatientReception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class PatientReceptionRepository
{
    public function paginate(string $role, int $userId, array $filters): LengthAwarePaginator
    {
        $query = PatientReception::query()
            ->with('prescription:id,reception_id,prescription_code')
            ->when($role !== 'DOCTOR', fn (Builder $builder) => $builder->with(
                'prescription.payment:id,prescription_id,status,receipt_code,receipt_issued_at'
            ))
            ->when($role === 'DOCTOR', fn (Builder $builder) => $builder->where('assigned_doctor_id', $userId))
            ->when(isset($filters['status']), fn (Builder $builder) => $builder->where('status', $filters['status']))
            ->when(!isset($filters['status']) && $role === 'DOCTOR', fn (Builder $builder) => $builder->whereIn('status', [PatientReception::WAITING, PatientReception::IN_PROGRESS]))
            ->when(isset($filters['specialty_id']), fn (Builder $builder) => $builder->where('specialty_id', $filters['specialty_id']))
            ->when(($filters['search'] ?? '') !== '', function (Builder $builder) use ($filters): void {
                $search = trim($filters['search']);
                $builder->where(function (Builder $nested) use ($search): void {
                    $nested->where('reception_code', 'like', "%{$search}%")
                        ->orWhere('patient_name', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%")
                        ->orWhere('citizen_id', 'like', "%{$search}%")
                        ->orWhere('insurance_card_no', 'like', "%{$search}%");
                });
            });

        return $query->latest()->paginate(15);
    }

    public function findOrFail(int $id): PatientReception
    {
        return PatientReception::query()->findOrFail($id);
    }
}
