<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freezer_commands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freezer_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            $table->index(['freezer_device_id', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freezer_commands');
    }
};
