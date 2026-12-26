<?php

use FleetCart\Support\BdLocations;
use Illuminate\Support\Facades\DB;
use Modules\Storefront\Http\Controllers\BdLocationController;

uses(Tests\TestCase::class);

it('covers all 64 districts and 503 upazilas, division by division', function () {
    $perDivision = [];

    foreach (BdLocations::all() as $district) {
        $perDivision[$district['division']] = ($perDivision[$district['division']] ?? 0) + count($district['upazilas']);
    }

    ksort($perDivision);

    expect(BdLocations::all())->toHaveCount(64)
        ->and($perDivision)->toBe([
            'Barishal' => 42, 'Chattogram' => 108, 'Dhaka' => 89, 'Khulna' => 59,
            'Mymensingh' => 36, 'Rajshahi' => 68, 'Rangpur' => 60, 'Sylhet' => 41,
        ])
        ->and(array_sum($perDivision))->toBe(503);
});

it('lists no thana twice within a district and puts Dhaka first', function () {
    foreach (BdLocations::all() as $name => $district) {
        $options = BdLocations::options($name, $district);

        expect($options)->toBe(array_values(array_unique($options)));
    }

    expect(array_key_first(BdLocations::all()))->toBe('Dhaka');
});

it('offers exactly these places at checkout', function () {
    $controller = new BdLocationController;
    $districts = $controller->districts()->getData(true);

    expect(array_column($districts, 'name'))->toBe(array_keys(BdLocations::all()));

    foreach ($districts as $district) {
        $thanas = $controller->thanas($district['id'])->getData(true);

        expect(array_column($thanas, 'name'))
            ->toBe(BdLocations::options($district['name'], BdLocations::all()[$district['name']]));
    }
});

it('can be repeated without adding rows', function () {
    DB::beginTransaction();
    $before = [DB::table('bd_districts')->count(), DB::table('bd_thanas')->count()];
    BdLocations::sync();
    $after = [DB::table('bd_districts')->count(), DB::table('bd_thanas')->count()];
    DB::rollBack();

    expect($after)->toBe($before);
});
