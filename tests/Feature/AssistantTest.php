<?php

use Illuminate\Support\Facades\Http;
use Modules\Storefront\Assistant\Assistant;

uses(Tests\TestCase::class);

it('is disabled by default', function () {
    config(['services.assistant.enabled' => false]);
    expect(Assistant::enabled())->toBeFalse();
});

it('tokenises questions and ignores short words', function () {
    expect(Assistant::tokens('Is the Vitamin C serum good for me?'))->toBe(['vitamin', 'serum', 'good']);
});

it('answers from the catalogue without any external call when no key is set', function () {
    config(['services.assistant.key' => null]);
    Http::fake();

    $r = Assistant::ask('vitamin serum');

    expect($r['source'])->toBe('catalogue');
    expect($r['products'])->not->toBeEmpty();
    expect($r['products'][0])->toHaveKeys(['name', 'url', 'price']);
    Http::assertNothingSent();
});

it('sends only the question and catalogue context to the AI, never customer data', function () {
    config(['services.assistant.key' => 'test-key']);
    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['text' => 'Try the Vitamin C Serum.']]], 200)]);

    $r = Assistant::ask('which serum for dull skin');

    expect($r['source'])->toBe('ai')->and($r['answer'])->toBe('Try the Vitamin C Serum.');

    Http::assertSent(function ($request) {
        $body = json_encode($request->data());

        return $request->hasHeader('x-api-key', 'test-key')
            && $request['messages'][0]['content'] === 'which serum for dull skin'
            && ! str_contains($body, '@');
    });
});

it('falls back to the catalogue when the AI call fails', function () {
    config(['services.assistant.key' => 'test-key']);
    Http::fake(['api.anthropic.com/*' => Http::response([], 500)]);

    expect(Assistant::ask('vitamin serum')['source'])->toBe('catalogue');
});
