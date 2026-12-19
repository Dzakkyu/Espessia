<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'toppings'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->binary('image_data')->nullable();
                $table->string('image_mime', 100)->nullable();
            });
        }

        foreach (['products', 'toppings'] as $tableName) {
            DB::table($tableName)->orderBy('id')->select(['id', 'image_url'])->whereNotNull('image_url')->where('image_url', '!=', '')->chunkById(100, function ($rows) use ($tableName) {
                foreach ($rows as $row) {
                    $relativePath = ltrim(str_replace('/storage/', '', $row->image_url), '/');
                    $localPath = storage_path('app/public/'.$relativePath);

                    if (! is_file($localPath)) {
                        continue;
                    }

                    DB::table($tableName)->where('id', $row->id)->update([
                        'image_data' => file_get_contents($localPath),
                        'image_mime' => mime_content_type($localPath) ?: 'application/octet-stream',
                        'image_url' => '',
                    ]);
                }
            });
        }

        foreach (['products', 'toppings'] as $tableName) {
            DB::table($tableName)->where('image_url', '!=', '')->update(['image_url' => '']);
        }
    }

    public function down(): void
    {
        foreach (['products', 'toppings'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['image_data', 'image_mime']);
            });
        }
    }
};
