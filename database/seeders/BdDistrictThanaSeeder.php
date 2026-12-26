<?php

namespace Database\Seeders;

use FleetCart\Support\BdLocations;
use Illuminate\Database\Seeder;

class BdDistrictThanaSeeder extends Seeder
{
    public function run()
    {
        BdLocations::sync();
    }
}
