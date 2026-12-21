<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Admin role (the first role, created at install) stores an explicit permission map, so permissions added by new features
 * (Q&A, loyalty, appointments) must be granted or the admin pages bounce in a redirect loop.
 */
return new class extends Migration {
    private array $granted = [
        'admin.product_questions.index', 'admin.product_questions.edit', 'admin.product_questions.destroy',
        'admin.loyalty.index', 'admin.loyalty.edit',
        'admin.appointments.index', 'admin.appointments.edit',
    ];


    public function up(): void
    {
        $role = DB::table('roles')->orderBy('id')->first();

        if (! $role) {
            return;
        }

        $permissions = json_decode($role->permissions ?? '{}', true) ?: [];

        foreach ($this->granted as $key) {
            $permissions[$key] = true;
        }

        DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
    }


    public function down(): void
    {
    }
};
