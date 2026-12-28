<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Steadfast parcel of an order. Do not call setting() here: the server migrates before the settings are loaded.
 * The first try on the server stopped after adding the columns, hence the check.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'steadfast_consignment_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('steadfast_consignment_id', 50)->nullable()->unique();
            $table->decimal('steadfast_cod_amount', 18, 4)->unsigned()->nullable();
            $table->string('steadfast_status', 50)->nullable();
            $table->dateTime('steadfast_updated_at')->nullable();
        });
    }


    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['steadfast_consignment_id']);
            $table->dropColumn(['steadfast_consignment_id', 'steadfast_cod_amount', 'steadfast_status', 'steadfast_updated_at']);
        });
    }
};
