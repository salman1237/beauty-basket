<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Stock history, buying prices, and the permissions for both, granted to the Admin role. */
return new class extends Migration
{
    private array $permissions = ['admin.stock.index' => true, 'admin.stock.edit' => true, 'admin.reports.profit' => true];


    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->increments('id');
            // No foreign keys: the history stays when a size, a product or an order is deleted.
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('product_variant_id')->nullable();
            $table->unsignedInteger('order_id')->nullable()->index();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('reason', 20);
            $table->integer('change');
            $table->integer('qty_after')->nullable();
            $table->decimal('unit_cost', 18, 4)->unsigned()->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['product_id', 'product_variant_id']);
        });

        foreach (['products', 'product_variants'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->decimal('cost_price', 18, 4)->unsigned()->nullable()->after('selling_price'));
        }

        // The buying price at the time of the sale, so that a later price change does not alter old months.
        Schema::table('order_products', fn (Blueprint $table) => $table->decimal('unit_cost', 18, 4)->unsigned()->nullable()->after('unit_price'));

        $this->setPermissions(fn (array $current) => $this->permissions + $current);
    }


    public function down(): void
    {
        Schema::table('order_products', fn (Blueprint $table) => $table->dropColumn('unit_cost'));

        foreach (['products', 'product_variants'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('cost_price'));
        }

        Schema::dropIfExists('stock_movements');

        $this->setPermissions(fn (array $current) => array_diff_key($current, $this->permissions));
    }


    private function setPermissions(callable $change): void
    {
        // The first role is the Admin role created at install; it stores an explicit permission map.
        $role = DB::table('roles')->orderBy('id')->first();

        if ($role) {
            $permissions = $change(json_decode($role->permissions ?? '{}', true) ?: []);

            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        }
    }
};
