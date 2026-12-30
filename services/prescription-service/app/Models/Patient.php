<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Patient extends Model
{
    protected $fillable = [
        'patient_code', 'citizen_id', 'patient_name', 'date_of_birth', 'gender', 'phone', 'address',
    ];

    protected $casts = ['date_of_birth' => 'date:Y-m-d'];

    public function receptions(): HasMany
    {
        return $this->hasMany(PatientReception::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }
}
