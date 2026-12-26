<?php

use FleetCart\Support\BdLocations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Fills the checkout's district and thana lists; older rows with outdated names are renamed or switched off, not deleted. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['Comilla' => 'Cumilla', 'Jessore' => 'Jashore'] as $old => $new) {
            DB::table('bd_districts')->where('name', $old)->update(['name' => $new]);
        }

        BdLocations::sync();

        foreach (BdLocations::all() as $name => $district) {
            DB::table('bd_thanas')
                ->where('district_id', DB::table('bd_districts')->where('name', $name)->value('id'))
                ->whereNotIn('name', BdLocations::options($name, $district))
                ->update(['is_active' => false]);
        }
    }


    public function down(): void
    {
        // Reference data; nothing to undo.
    }
};
