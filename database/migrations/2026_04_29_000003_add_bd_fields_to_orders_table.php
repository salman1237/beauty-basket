<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBdFieldsToOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('billing_district')->nullable()->after('billing_country');
            $table->string('billing_thana')->nullable()->after('billing_district');
            $table->string('bkash_transaction_id')->nullable()->after('note');
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['billing_district', 'billing_thana', 'bkash_transaction_id']);
        });
    }
}
