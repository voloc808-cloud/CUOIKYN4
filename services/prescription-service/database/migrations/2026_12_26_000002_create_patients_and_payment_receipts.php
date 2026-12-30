<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->string('patient_code', 30)->nullable();
            $table->string('citizen_id', 20)->unique();
            $table->string('patient_name', 150);
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('address', 300)->nullable();
            $table->timestamps();
        });

        Schema::table('patient_receptions', function (Blueprint $table): void {
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
        });

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
        });

        Schema::table('prescription_payments', function (Blueprint $table): void {
            $table->string('receipt_code', 40)->nullable();
            $table->timestamp('receipt_issued_at')->nullable();
        });

        $this->backfillPatientsFromReceptions();

        Schema::table('patients', function (Blueprint $table): void {
            $table->unique('patient_code');
        });
    }

    public function down(): void
    {
        Schema::table('prescription_payments', function (Blueprint $table): void {
            $table->dropColumn(['receipt_code', 'receipt_issued_at']);
        });

        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropForeign(['patient_id']);
            $table->dropColumn('patient_id');
        });

        Schema::table('patient_receptions', function (Blueprint $table): void {
            $table->dropForeign(['patient_id']);
            $table->dropColumn('patient_id');
        });

        Schema::dropIfExists('patients');
    }

    private function backfillPatientsFromReceptions(): void
    {
        DB::table('patient_receptions')->orderBy('id')->chunk(100, function ($receptions): void {
            foreach ($receptions as $reception) {
                $patient = DB::table('patients')->where('citizen_id', $reception->citizen_id)->first();

                if ($patient === null) {
                    $patientId = DB::table('patients')->insertGetId([
                        'patient_code' => null,
                        'citizen_id' => $reception->citizen_id,
                        'patient_name' => $reception->patient_name,
                        'date_of_birth' => $reception->date_of_birth,
                        'gender' => $reception->gender,
                        'phone' => $reception->phone,
                        'address' => $reception->address,
                        'created_at' => $reception->created_at,
                        'updated_at' => $reception->updated_at,
                    ]);
                    $patientCode = 'BN-'.str_pad((string) $patientId, 8, '0', STR_PAD_LEFT);
                    DB::table('patients')->where('id', $patientId)->update(['patient_code' => $patientCode]);
                    $patientIdValue = (int) $patientId;
                } else {
                    $patientIdValue = (int) $patient->id;
                    $patientCode = (string) $patient->patient_code;
                }

                DB::table('patient_receptions')->where('id', $reception->id)->update([
                    'patient_id' => $patientIdValue,
                    'patient_code' => $patientCode,
                ]);
                DB::table('prescriptions')->where('reception_id', $reception->id)->update([
                    'patient_id' => $patientIdValue,
                    'patient_code' => $patientCode,
                ]);
            }
        });
    }
};
