<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBdDistrictsTable extends Migration
{
    public function up()
    {
        Schema::create('bd_districts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('division')->nullable();
            $table->boolean('is_dhaka')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('bd_districts');
    }
}
