<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** The Steadfast parcel of an order, and the secret Steadfast must send with its status updates. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('steadfast_consignment_id', 50)->nullable()->unique();
            $table->decimal('steadfast_cod_amount', 18, 4)->unsigned()->nullable();
            $table->string('steadfast_status', 50)->nullable();
            $table->dateTime('steadfast_updated_at')->nullable();
        });

        if (blank(setting('steadfast_webhook_token'))) {
            setting(['steadfast_webhook_token' => Str::random(48)]);
        }
    }


    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['steadfast_consignment_id']);
            $table->dropColumn(['steadfast_consignment_id', 'steadfast_cod_amount', 'steadfast_status', 'steadfast_updated_at']);
        });
    }
};
