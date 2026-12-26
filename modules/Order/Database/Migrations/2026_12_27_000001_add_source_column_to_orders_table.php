<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Where an order came from (null = the website), and the permission to enter one, granted to the Admin role. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 20)->nullable()->after('id');
        });

        $this->setPermission(fn (array $permissions) => $permissions + ['admin.orders.create' => true]);
    }


    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        $this->setPermission(fn (array $permissions) => array_diff_key($permissions, ['admin.orders.create' => true]));
    }


    private function setPermission(callable $change): void
    {
        // The first role is the Admin role created at install; it stores an explicit permission map.
        $role = DB::table('roles')->orderBy('id')->first();

        if ($role) {
            $permissions = $change(json_decode($role->permissions ?? '{}', true) ?: []);

            DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
        }
    }
};
