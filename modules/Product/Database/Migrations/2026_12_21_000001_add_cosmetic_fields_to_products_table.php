<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('unit_label')->nullable()->after('sku');
            $table->string('country_of_origin')->nullable()->after('unit_label');
            $table->string('barcode')->nullable()->index()->after('country_of_origin');
            $table->string('expiry_note')->nullable()->after('barcode');
        });
    }


    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['unit_label', 'country_of_origin', 'barcode', 'expiry_note']);
        });
    }
};
