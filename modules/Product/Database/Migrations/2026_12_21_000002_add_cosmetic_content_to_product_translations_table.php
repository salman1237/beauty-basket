<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('product_translations', function (Blueprint $table) {
            $table->text('ingredients')->nullable();
            $table->text('how_to_use')->nullable();
            $table->text('benefits')->nullable();
        });
    }


    public function down(): void
    {
        Schema::table('product_translations', function (Blueprint $table) {
            $table->dropColumn(['ingredients', 'how_to_use', 'benefits']);
        });
    }
};
