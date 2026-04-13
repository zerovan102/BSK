<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations.Tabel doctors dengan spesialisasi dan jadwal **/
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->string('doctor_code')->unique(); // DOC-2024-0001
            $table->string('name');
            $table->string('specialization');
            $table->string('license_number')->unique(); // Nomor SIP/STR
            $table->string('phone', 20)->nullable();
            $table->text('bio')->nullable();
            $table->integer('consultation_fee')->default(0); // dalam rupiah
            $table->json('available_days')->nullable(); // ["monday", "tuesday", ...]
            $table->time('practice_start_time')->nullable();
            $table->time('practice_end_time')->nullable();
            $table->integer('slot_duration_minutes')->default(30);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('user_id');
            $table->index('specialization');
            $table->index('is_available');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctors');
    }
};
