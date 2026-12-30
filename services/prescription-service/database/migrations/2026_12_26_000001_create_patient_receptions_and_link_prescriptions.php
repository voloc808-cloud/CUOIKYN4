<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_receptions', function (Blueprint $table): void {
            $table->id();
            $table->string('reception_code', 50)->unique();
            $table->string('patient_name', 150);
            $table->string('patient_code', 50)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('citizen_id', 20);
            $table->boolean('has_insurance')->default(false);
            $table->string('insurance_card_no', 30)->nullable();
            $table->unsignedTinyInteger('insurance_benefit_percent')->default(0);
            $table->text('initial_symptoms')->nullable();
            $table->unsignedBigInteger('specialty_id');
            $table->string('specialty_name', 120);
            $table->unsignedBigInteger('assigned_doctor_id');
            $table->string('assigned_doctor_name', 150);
            $table->unsignedBigInteger('received_by');
            $table->string('status', 20)->default('WAITING');
            $table->timestamps();

            $table->index(['assigned_doctor_id', 'status']);
            $table->index('citizen_id');
        });

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->foreignId('reception_id')->nullable()->constrained('patient_receptions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropForeign(['reception_id']);
            $table->dropColumn('reception_id');
        });

        Schema::dropIfExists('patient_receptions');
    }
};
