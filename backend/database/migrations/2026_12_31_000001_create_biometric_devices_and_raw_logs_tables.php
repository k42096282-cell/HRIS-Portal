<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->string('serial_number')->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('biometric_raw_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('biometric_device_id')->constrained('biometric_devices')->cascadeOnDelete();
            $table->string('pin');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('punched_at');
            $table->string('verify_mode')->nullable();
            $table->string('status_code')->nullable();
            $table->boolean('processed')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['pin', 'punched_at'], 'biometric_raw_unique_punch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_raw_logs');
        Schema::dropIfExists('biometric_devices');
    }
};
