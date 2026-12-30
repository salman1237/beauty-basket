<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('products', 'show_size_chart')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('show_size_chart')->default(true)->after('is_virtual');
        });
    }


    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('show_size_chart');
        });
    }
};
