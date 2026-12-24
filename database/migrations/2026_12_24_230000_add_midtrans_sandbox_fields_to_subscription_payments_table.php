<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_status', 32)->nullable();
            $table->string('gateway_transaction_id', 128)->nullable()->unique();
            $table->text('gateway_qr_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropUnique(['gateway_transaction_id']);
            $table->dropColumn(['gateway', 'gateway_status', 'gateway_transaction_id', 'gateway_qr_url']);
        });
    }
};
