<?php

namespace Modules\Account\Http\Controllers;

use Modules\User\Loyalty;
use Modules\Cart\Facades\Cart;
use Modules\User\Entities\LoyaltyEntry;

class AccountLoyaltyController
{
    public function index()
    {
        $userId = auth()->id();

        return view('storefront::public.account.loyalty.index', [
            'balance' => Loyalty::balance($userId),
            'pointValue' => Loyalty::pointValue(),
            'entries' => LoyaltyEntry::where('user_id', $userId)->latest('id')->paginate(15),
        ]);
    }


    public function redeem()
    {
        $data = request()->validate(['points' => ['required', 'integer', 'min:1']]);

        $coupon = Loyalty::redeem(auth()->id(), (int) $data['points']);

        if (! $coupon) {
            return back()->withErrors(['points' => trans('storefront::loyalty.not_enough')]);
        }

        Cart::applyCoupon($coupon);

        return redirect()->route('cart.index')->with('success', trans('storefront::loyalty.redeemed', ['code' => $coupon->code]));
    }
}
