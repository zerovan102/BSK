<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel medical_records - rekam medis pasien
     * Data sensitif - hanya dokter yang menangani & admin yang bisa akses
     */
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_code')->unique(); // REC-2024-0001
            $table->foreignId('patient_id')->constrained('patients')->onDelete('restrict');
            $table->foreignId('doctor_id')->constrained('doctors')->onDelete('restrict');
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->onDelete('set null');

            // Data medis
            $table->text('chief_complaint'); // Keluhan utama
            $table->text('diagnosis');
            $table->text('diagnosis_code')->nullable(); // ICD-10 code
            $table->text('treatment'); // Tindakan yang dilakukan
            $table->text('prescription')->nullable(); // Resep obat
            $table->json('vital_signs')->nullable(); // {bp, pulse, temp, weight, height}
            $table->text('lab_results')->nullable();
            $table->text('notes')->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->date('follow_up_date')->nullable();

            // Audit fields - untuk keperluan medico-legal
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->json('edit_history')->nullable(); // Track semua perubahan

            $table->timestamp('record_date');
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('patient_id');
            $table->index('doctor_id');
            $table->index('appointment_id');
            $table->index('record_date');
            $table->index('record_code');
        });

        // Tabel audit log untuk medical records (immutable)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->string('action'); // create, read, update, delete
            $table->string('model_type'); // MedicalRecord, Appointment, etc.
            $table->unsignedBigInteger('model_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45);
            $table->string('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at');

            $table->index(['user_id', 'created_at']);
            $table->index(['model_type', 'model_id']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('medical_records');
    }
};
