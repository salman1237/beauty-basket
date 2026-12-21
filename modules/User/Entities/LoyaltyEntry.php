<?php

namespace Modules\User\Entities;

use Modules\Support\Eloquent\Model;

class LoyaltyEntry extends Model
{
    protected $table = 'loyalty_ledger';

    protected $fillable = ['user_id', 'points', 'reason', 'note', 'order_id'];
}
