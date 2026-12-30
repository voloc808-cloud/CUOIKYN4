<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class PrescriptionPayment extends Model
{
    protected $fillable = ['prescription_id', 'benefit_percent', 'items', 'total', 'insurance_amount', 'patient_amount', 'method', 'status', 'confirmed_by', 'confirmed_at', 'receipt_code', 'receipt_issued_at'];
    protected $casts = ['items' => 'array', 'confirmed_at' => 'datetime', 'receipt_issued_at' => 'datetime'];
}
