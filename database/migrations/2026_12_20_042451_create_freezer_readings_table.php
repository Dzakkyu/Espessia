<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freezer_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freezer_device_id')->constrained()->cascadeOnDelete();
            $table->decimal('temperature', 5, 2);
            $table->decimal('humidity', 5, 2)->nullable();
            $table->decimal('voltage', 5, 2)->nullable();
            $table->decimal('current', 5, 2)->nullable();
            $table->boolean('peltier_state')->default(false);
            $table->timestamps();
            $table->index(['freezer_device_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freezer_readings');
    }
};
