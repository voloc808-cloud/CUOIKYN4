<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
final class CitizenIdChangeLog extends Model
{
    protected $fillable = ['reception_id','old_citizen_id','new_citizen_id','reason','changed_by','changed_at'];
    protected $casts = ['changed_at' => 'datetime'];
}
