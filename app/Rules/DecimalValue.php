<?php

namespace App\Rules;

use App\Support\Decimal;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class DecimalValue implements ValidationRule
{
    public function __construct(
        private readonly string $maximum,
        private readonly int $scale,
        private readonly bool $wholeNumber = false
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ((! is_string($value) && ! is_int($value))
            || ! Decimal::fits($value, $this->maximum, $this->scale, $this->wholeNumber)) {
            $fail("Nilai {$attribute} harus berupa angka desimal yang valid dan tidak melebihi {$this->maximum}.");
        }
    }
}
