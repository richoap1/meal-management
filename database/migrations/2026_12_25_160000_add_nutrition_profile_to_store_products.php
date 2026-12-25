<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('store_products', 'nutrition_profile')) {
            Schema::table('store_products', function (Blueprint $table) {
                $table->json('nutrition_profile')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom: mungkin telah dibuat migration lama
        // dan sudah berisi informasi gizi yang dimasukkan admin.
        // Penghapusan data harus dilakukan lewat migration terpisah.
    }
};
