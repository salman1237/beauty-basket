<?php

use Illuminate\Support\Facades\Validator;
use Modules\Order\Rules\BangladeshMobile;

uses(Tests\TestCase::class);

it('accepts Bangladesh mobile numbers in common formats', function (string $phone) {
    expect(BangladeshMobile::isValid($phone))->toBeTrue();
})->with(['01712345678', '01312345678', '01912345678', '+8801712345678', '8801712345678', '017 1234 5678', '017-1234-5678']);

it('rejects everything else', function (?string $phone) {
    expect(BangladeshMobile::isValid($phone))->toBeFalse();
})->with(['01212345678', '0171234567', '017123456789', '1712345678', '+9101712345678', 'abcdefghijk', '', null]);

it('normalises to the 11-digit local form', function () {
    expect(BangladeshMobile::normalize('+88 017-1234-5678'))->toBe('01712345678');
    expect(BangladeshMobile::normalize('8801912345678'))->toBe('01912345678');
});

it('fails validation with a translated message', function () {
    $v = Validator::make(['phone' => '12345'], ['phone' => [new BangladeshMobile]]);

    expect($v->fails())->toBeTrue();
    expect($v->errors()->first('phone'))->toBe(trans('order::validation.bd_mobile'))->not->toBe('order::validation.bd_mobile');
});
