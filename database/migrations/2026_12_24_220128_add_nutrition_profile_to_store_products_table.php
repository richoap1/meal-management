<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', function (Blueprint $table) {

            $table->json('nutrition_profile')->nullable();

        });
    }

    public function down(): void
    {
        Schema::table('store_products', function (Blueprint $table) {

            $table->dropColumn('nutrition_profile');

        });
    }
};