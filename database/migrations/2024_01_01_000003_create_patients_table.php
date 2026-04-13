<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel patients - profil lengkap pasien
     */
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('patient_code')->unique(); // PAT-2024-0001
            $table->string('name');
            $table->date('birth_date');
            $table->enum('gender', ['male', 'female']);
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('blood_type', 5)->nullable(); // A, B, AB, O (+/-)
            $table->text('allergies')->nullable();
            $table->text('chronic_conditions')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->string('insurance_number')->nullable();
            $table->enum('insurance_type', ['bpjs', 'private', 'none'])->default('none');
            $table->timestamps();
            $table->softDeletes();

            // Indexes untuk performa query
            $table->index('user_id');
            $table->index('patient_code');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
