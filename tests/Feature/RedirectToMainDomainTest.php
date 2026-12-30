<?php

use FleetCart\Http\Middleware\RedirectToMainDomain;
use Illuminate\Http\Request;

uses(Tests\TestCase::class);

function passThroughMainDomain(string $url, string $method = 'GET')
{
    config(['app.url' => 'https://shop.test', 'app.redirect_hosts' => ['old.test', 'www.shop.test']]);

    return (new RedirectToMainDomain)->handle(Request::create($url, $method), fn () => response('page'));
}

it('sends the old domain and www to the same page on the main domain', function (string $host) {
    $response = passThroughMainDomain("https://$host/en/products/shoe?fbclid=abc&size=38");

    expect($response->getStatusCode())->toBe(301)
        ->and($response->headers->get('Location'))->toBe('https://shop.test/en/products/shoe?fbclid=abc&size=38');
})->with(['old.test', 'www.shop.test']);

it('leaves the main domain and the health check alone', function (string $host) {
    expect(passThroughMainDomain("https://$host/en")->getContent())->toBe('page');
})->with(['shop.test', 'localhost']);

it('keeps courier webhooks working on the old domain', function () {
    expect(passThroughMainDomain('https://old.test/webhooks/steadfast', 'POST')->getContent())->toBe('page');
});
