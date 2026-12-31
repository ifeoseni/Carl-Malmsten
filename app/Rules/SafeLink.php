<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A menu or card link: a web, email or phone address, or a path on this site. Never a script. */
class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! preg_match('~^(https?://|mailto:|tel:|[/#?]|[^:]*$)~i', trim((string) $value))) {
            $fail('Links must be a web address, an email or phone link, or a page on this site.');
        }
    }
}
