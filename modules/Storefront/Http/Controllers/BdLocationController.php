<?php

namespace Modules\Storefront\Http\Controllers;

use FleetCart\Models\BdDistrict;
use Illuminate\Routing\Controller;

class BdLocationController extends Controller
{
    /**
     * Get all active districts.
     */
    public function districts()
    {
        $districts = BdDistrict::active()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'division', 'is_dhaka']);

        return response()->json($districts);
    }

    /**
     * Get thanas for a given district.
     */
    public function thanas($districtId)
    {
        $district = BdDistrict::findOrFail($districtId);

        $thanas = $district->thanas()
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        return response()->json($thanas);
    }
}
