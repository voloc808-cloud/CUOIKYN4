<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('citizen_id_change_logs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('reception_id')->constrained('patient_receptions')->cascadeOnDelete();
            $table->string('old_citizen_id', 20); $table->string('new_citizen_id', 20); $table->text('reason');
            $table->unsignedBigInteger('changed_by'); $table->timestamp('changed_at'); $table->timestamps();
            $table->index(['reception_id', 'changed_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('citizen_id_change_logs'); }
};
