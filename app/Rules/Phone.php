<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Same rule as validation.js `phone`: digits, spaces, + ( ) - only; 7–15 digits. */
class Phone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $v = trim((string) $value);
        if (! preg_match('/^[+\d\s()\-]+$/', $v)) {
            $fail('Phone number can only contain digits, spaces, +, ( ) and -.');

            return;
        }
        $digits = strlen(preg_replace('/\D/', '', $v));
        if ($digits < 7 || $digits > 15) {
            $fail('Enter a phone number with 7 to 15 digits.');
        }
    }
}
