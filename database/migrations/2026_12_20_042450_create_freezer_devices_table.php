<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freezer_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('serial_number', 100)->unique();
            $table->string('api_token_hash', 64)->unique();
            $table->decimal('target_temperature', 5, 2)->default(-12);
            $table->decimal('hysteresis', 4, 2)->default(1.5);
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('humidity', 5, 2)->nullable();
            $table->decimal('voltage', 5, 2)->nullable();
            $table->decimal('current', 5, 2)->nullable();
            $table->boolean('peltier_state')->default(false);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('firmware_version', 30)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'is_online']);
            $table->index('last_seen_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freezer_devices');
    }
};
