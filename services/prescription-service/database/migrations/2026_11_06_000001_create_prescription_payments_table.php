<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('prescription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prescription_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('benefit_percent');
            $table->json('items');
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('insurance_amount');
            $table->unsignedBigInteger('patient_amount');
            $table->string('method', 10);
            $table->string('status', 20)->default('PENDING');
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('prescription_payments'); }
};
