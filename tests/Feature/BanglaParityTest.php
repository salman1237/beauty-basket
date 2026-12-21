<?php

uses(Tests\TestCase::class);

function flatKeys(array $a, string $prefix = ''): array
{
    $out = [];
    foreach ($a as $k => $v) {
        is_array($v) ? $out = array_merge($out, flatKeys($v, "$prefix$k.")) : $out[] = "$prefix$k";
    }

    return $out;
}

it('has a Bangla key for every shopper-facing English key', function (string $module, string $file) {
    $dir = base_path("modules/$module/Resources/lang");
    $en = flatKeys(require "$dir/en/$file.php");
    $bn = flatKeys(require "$dir/bn/$file.php");

    expect(array_values(array_diff($en, $bn)))->toBe([]);
})->with([
    ['Storefront', 'account'], ['Storefront', 'cart'], ['Storefront', 'checkout'], ['Storefront', 'layouts'],
    ['Storefront', 'order_complete'], ['Storefront', 'compare'], ['Storefront', '404'], ['Storefront', 'contact'],
    ['Storefront', 'track_order'], ['Storefront', 'appointments'], ['Storefront', 'loyalty'], ['Storefront', 'product_qa'],
    ['User', 'auth'], ['Cart', 'messages'], ['Checkout', 'messages'], ['Checkout', 'attributes'],
]);
