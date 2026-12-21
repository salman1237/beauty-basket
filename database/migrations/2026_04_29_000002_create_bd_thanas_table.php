<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBdThanasTable extends Migration
{
    public function up()
    {
        Schema::create('bd_thanas', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('district_id');
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('district_id')->references('id')->on('bd_districts')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('bd_thanas');
    }
}
