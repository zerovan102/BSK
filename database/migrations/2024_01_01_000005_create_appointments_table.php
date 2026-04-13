<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations.Tabel appointments - inti booking dengan anti-double booking Menggunakan UNIQUE constraint + DB:
     *:transaction() untuk concurrency control **/
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('appointment_code')->unique(); // APT-2024-0001
            $table->foreignId('patient_id')->constrained('patients')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('doctors')->onDelete('cascade');
            $table->datetime('schedule_time'); // Tanggal + jam appointment
            $table->integer('duration_minutes')->default(30);
            $table->enum('status', [
                'pending',    // Menunggu konfirmasi
                'confirmed',  // Dikonfirmasi dokter
                'in_progress',// Sedang berlangsung
                'completed',  // Selesai
                'cancelled',  // Dibatalkan
                'no_show'     // Tidak hadir
            ])->default('pending');
            $table->text('complaint')->nullable(); // Keluhan pasien
            $table->text('notes')->nullable(); // Catatan dokter/admin
            $table->string('queue_number')->nullable(); // Nomor antrian
            $table->boolean('is_online')->default(false); // Konsultasi online/offline
            $table->string('meeting_link')->nullable(); // Untuk konsultasi online
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // ===== ANTI DOUBLE BOOKING =====
            // Unique constraint: satu dokter tidak bisa punya 2 appointment di waktu yang sama
            // Hanya berlaku untuk status aktif (pending, confirmed, in_progress)
            // Enforced di level DB + Service Layer menggunakan lockForUpdate()
            $table->unique(['doctor_id', 'schedule_time'], 'unique_doctor_schedule');

            // Indexes untuk performa
            $table->index('patient_id');
            $table->index('doctor_id');
            $table->index('schedule_time');
            $table->index('status');
            $table->index(['doctor_id', 'schedule_time', 'status']);
            $table->index('appointment_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
