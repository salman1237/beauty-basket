<?php

namespace Modules\Storefront\Http\Controllers;

use Illuminate\Contracts\View\View;
use Modules\FlashSale\Entities\FlashSale;

class FlashDealController
{
    /** /offers: every campaign that is live right now. */
    public function index(): View
    {
        return view('storefront::public.flash_deals.index', [
            'campaigns' => FlashSale::liveCampaigns(),
        ]);
    }


    /** /flash-deals/{slug}: one campaign with its countdown and products. */
    public function show(string $slug): View
    {
        $campaign = FlashSale::findLiveBySlug($slug);

        abort_if(is_null($campaign), 404);

        return view('storefront::public.flash_deals.show', [
            'campaign' => $campaign,
            'products' => $campaign->liveProducts(),
        ]);
    }
}
