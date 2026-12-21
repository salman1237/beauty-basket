<?php

namespace Modules\Order\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Bangladesh mobile number: 01[3-9]XXXXXXXX, optionally written with +88 / 88 and with spaces or dashes. */
class BangladeshMobile implements ValidationRule
{
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/[\s\-()]+/', '', (string) $phone);

        return preg_replace('/^(?:\+?88)(?=01)/', '', $digits);
    }


    public static function isValid(?string $phone): bool
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', self::normalize($phone));
    }


    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid(is_string($value) ? $value : null)) {
            $fail(trans('order::validation.bd_mobile'));
        }
    }
}
