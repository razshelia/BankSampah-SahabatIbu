<?php

namespace Tests\Unit;

use App\Models\Nasabah;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NasabahDecimalTest extends TestCase
{
    public function test_decimal_helpers_accept_floating_point_values(): void
    {
        $this->assertSame('1.24', Nasabah::decimalRound(1.235, 2));
        $this->assertSame('1,234.50', Nasabah::decimalFormat(1234.5, 2));
    }

    public function test_decimal_round_rejects_non_finite_float_values(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Nasabah::decimalRound(INF, 2);
    }
}
