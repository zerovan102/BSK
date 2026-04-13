<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations.Tabel users utama - FK ke roles untuk RBAC **/
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password'); // bcrypt hash
            $table->foreignId('role_id')->constrained('roles')->onDelete('restrict');

            // Security fields
            $table->boolean('is_active')->default(true);
            $table->boolean('email_verified')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->integer('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable(); // Account lockout
            $table->string('last_login_ip', 45)->nullable(); // IPv4/IPv6
            $table->timestamp('last_login_at')->nullable();
            $table->string('two_factor_secret')->nullable(); // 2FA support
            $table->boolean('two_factor_enabled')->default(false);

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes(); // Soft delete untuk audit trail

            // Indexes
            $table->index('email');
            $table->index('role_id');
            $table->index('is_active');
            $table->index(['email', 'is_active']);
        });

        // Tabel untuk refresh token (Sanctum extended)
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // Token expiry
            $table->string('ip_address', 45)->nullable(); // Track IP
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['tokenable_id', 'tokenable_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');
    }
};
