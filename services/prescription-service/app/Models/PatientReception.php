<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class PatientReception extends Model
{
    public const WAITING = 'WAITING';
    public const IN_PROGRESS = 'IN_PROGRESS';
    public const DONE = 'DONE';
    public const CANCELLED = 'CANCELLED';

    public const STATUSES = [self::WAITING, self::IN_PROGRESS, self::DONE, self::CANCELLED];

    protected $fillable = [
        'reception_code', 'patient_name', 'patient_code', 'date_of_birth', 'gender', 'phone', 'address',
        'patient_id', 'citizen_id', 'has_insurance', 'insurance_card_no', 'insurance_benefit_percent', 'initial_symptoms',
        'specialty_id', 'specialty_name', 'assigned_doctor_id', 'assigned_doctor_name', 'received_by', 'status',
    ];

    // Clinical notes are only included explicitly in the doctor's history response.
    protected $hidden = ['diagnosis', 'medical_advice'];

    protected $casts = [
        'completed_at' => 'datetime',
        'date_of_birth' => 'date:Y-m-d',
        'has_insurance' => 'boolean',
        'insurance_benefit_percent' => 'integer',
    ];

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class, 'reception_id');
    }

    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function citizenIdChanges(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CitizenIdChangeLog::class, 'reception_id');
    }
}
