<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('payment_status');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_available', 'type']);
        });

        Schema::table('toppings', function (Blueprint $table) {
            $table->index(['is_available', 'category']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['payment_status']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['is_available', 'type']);
        });

        Schema::table('toppings', function (Blueprint $table) {
            $table->dropIndex(['is_available', 'category']);
        });
    }
};
