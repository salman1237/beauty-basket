<?php

namespace Modules\Shipping\Providers;

use Modules\Shipping\Method;
use Illuminate\Support\ServiceProvider;
use Modules\Shipping\Facades\ShippingMethod;

class ShippingServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot(): void
    {
        if (!config('app.installed')) {
            return;
        }

        $this->registerFreeShipping();
        $this->registerLocalPickup();
        $this->registerFlatRate();
        $this->registerInsideDhaka();
        $this->registerOutsideDhaka();
        $this->registerShopPickup();
    }


    private function registerFreeShipping()
    {
        if (!setting('free_shipping_enabled')) {
            return;
        }

        ShippingMethod::register('free_shipping', function () {
            return new Method('free_shipping', setting('free_shipping_label'), 0);
        });
    }


    private function registerLocalPickup()
    {
        if (!setting('local_pickup_enabled')) {
            return;
        }

        ShippingMethod::register('local_pickup', function () {
            return new Method('local_pickup', setting('local_pickup_label'), setting('local_pickup_cost') ?? 0);
        });
    }


    private function registerFlatRate()
    {
        if (!setting('flat_rate_enabled')) {
            return;
        }

        ShippingMethod::register('flat_rate', function () {
            return new Method('flat_rate', setting('flat_rate_label'), setting('flat_rate_cost') ?? 0);
        });
    }


    private function registerInsideDhaka()
    {
        if (!setting('inside_dhaka_enabled')) {
            return;
        }

        ShippingMethod::register('inside_dhaka', function () {
            return new Method('inside_dhaka', setting('inside_dhaka_label') ?: 'Inside Dhaka', setting('inside_dhaka_cost') ?? 80);
        });
    }


    private function registerOutsideDhaka()
    {
        if (!setting('outside_dhaka_enabled')) {
            return;
        }

        ShippingMethod::register('outside_dhaka', function () {
            return new Method('outside_dhaka', setting('outside_dhaka_label') ?: 'Outside Dhaka', setting('outside_dhaka_cost') ?? 130);
        });
    }


    private function registerShopPickup()
    {
        if (!setting('shop_pickup_enabled')) {
            return;
        }

        ShippingMethod::register('shop_pickup', function () {
            return new Method('shop_pickup', setting('shop_pickup_label') ?: 'Shop Pickup', setting('shop_pickup_cost') ?? 0);
        });
    }
}
