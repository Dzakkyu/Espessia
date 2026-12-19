<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(100)->after('base_price');
        });

        Schema::table('toppings', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(100)->after('price');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending')->after('status');
            $table->string('payment_method', 30)->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'payment_method']);
        });

        Schema::table('toppings', function (Blueprint $table) {
            $table->dropColumn('stock');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
