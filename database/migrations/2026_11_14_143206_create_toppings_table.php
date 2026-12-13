<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('toppings', function (Blueprint $table) {
            $table->id();
            $table->string('topping_name', 100);
            $table->enum('category', ['topping', 'sauce', 'side']);
            $table->unsignedInteger('price');
            $table->string('color_hex', 20);
            $table->string('image_url', 255)->default('');
            $table->boolean('is_available')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('toppings');
    }
};
