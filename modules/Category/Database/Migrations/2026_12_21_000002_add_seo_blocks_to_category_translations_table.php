<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('category_translations', function (Blueprint $table) {
            $table->text('seo_text')->nullable();
            $table->text('faq_text')->nullable();
        });
    }


    public function down(): void
    {
        Schema::table('category_translations', function (Blueprint $table) {
            $table->dropColumn(['seo_text', 'faq_text']);
        });
    }
};
