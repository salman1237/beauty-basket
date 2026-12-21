<?php

namespace Modules\User\Http\Controllers\Admin;

use Modules\User\Loyalty;
use Modules\User\Entities\User;
use Modules\User\Entities\LoyaltyEntry;

class LoyaltyController
{
    public function index()
    {
        return view('user::admin.loyalty.index', [
            'entries' => LoyaltyEntry::latest('id')->paginate(30),
            'users' => User::pluck('email', 'id'),
            'earnPer100' => Loyalty::earnPer100(),
            'pointValue' => Loyalty::pointValue(),
        ]);
    }


    public function adjust()
    {
        $data = request()->validate([
            'user_id' => ['required', 'exists:users,id'],
            'points' => ['required', 'integer', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        // Never let an admin adjustment push a balance below zero.
        if ($data['points'] < 0 && Loyalty::balance($data['user_id']) + $data['points'] < 0) {
            return back()->withErrors(['points' => trans('user::loyalty.below_zero')]);
        }

        Loyalty::adjust((int) $data['user_id'], (int) $data['points'], $data['note'] ?? null);

        return back()->withSuccess(trans('user::loyalty.adjusted'));
    }


    public function rates()
    {
        $data = request()->validate([
            'loyalty_points_per_100' => ['required', 'integer', 'min:0', 'max:100'],
            'loyalty_point_value' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        setting($data);

        return back()->withSuccess(trans('user::loyalty.rates_saved'));
    }
}
