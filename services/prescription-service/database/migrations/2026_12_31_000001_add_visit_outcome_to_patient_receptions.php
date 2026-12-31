<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patient_receptions', function (Blueprint $table): void {
            $table->text('diagnosis')->nullable();
            $table->text('medical_advice')->nullable();
            $table->dateTime('completed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('patient_receptions', function (Blueprint $table): void {
            $table->dropColumn(['diagnosis', 'medical_advice', 'completed_at']);
        });
    }
};
