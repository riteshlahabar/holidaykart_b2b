<?php

namespace Modules\Shared\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Shared\Support\IndianDate;

/** Use together with the "date" rule, which reports values that are no date at all. */
final class NotBeforeToday implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $time = is_string($value) ? strtotime($value) : false;

        if ($time !== false && date('Y-m-d', $time) < IndianDate::today()->toDateString()) {
            $fail('Please select today or a future date.');
        }
    }
}
