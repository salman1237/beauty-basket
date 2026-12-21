<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // A first attempt failed on the FK type after creating the table; finish it instead of dropping data.
        if (Schema::hasTable('product_questions')) {
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE product_questions MODIFY product_id INT UNSIGNED NOT NULL');
            Schema::table('product_questions', function (Blueprint $table) {
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            });

            return;
        }

        Schema::create('product_questions', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id')->unsigned()->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->text('question');
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }


    public function down(): void
    {
        Schema::dropIfExists('product_questions');
    }
};
