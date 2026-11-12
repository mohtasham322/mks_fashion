<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Same rule as validation.js `postcode`. */
class Postcode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        if (! preg_match('/^[A-Za-z0-9 \-]{3,10}$/', trim((string) $value))) {
            $fail('Enter a valid postal code.');
        }
    }
}
