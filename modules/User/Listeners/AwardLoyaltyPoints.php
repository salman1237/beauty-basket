<?php

namespace Modules\User\Listeners;

use Modules\User\Loyalty;
use Modules\Order\Events\OrderStatusChanged;

class AwardLoyaltyPoints
{
    public function handle(OrderStatusChanged $event): void
    {
        Loyalty::awardForOrder($event->order);
    }
}
