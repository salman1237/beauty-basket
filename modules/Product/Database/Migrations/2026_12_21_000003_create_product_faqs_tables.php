<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_faqs', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id')->unsigned()->index();
            $table->integer('position')->unsigned()->default(0);
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('product_faq_translations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_faq_id')->unsigned();
            $table->string('locale');
            $table->string('question');
            $table->text('answer');

            $table->unique(['product_faq_id', 'locale']);
            $table->foreign('product_faq_id')->references('id')->on('product_faqs')->onDelete('cascade');
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('product_faq_translations');
        Schema::dropIfExists('product_faqs');
    }
};
