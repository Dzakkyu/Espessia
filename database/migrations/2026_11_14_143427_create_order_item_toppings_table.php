<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_toppings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topping_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('unit_topping_price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_toppings');
    }
};
