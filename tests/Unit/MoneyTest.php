<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_converts_and_rounds_decimals_exactly(): void
    {
        $this->assertSame(1999, Money::cents('19.99'));
        $this->assertSame(101, Money::cents('1.005'));
        $this->assertSame(-150, Money::cents('-1.5'));
        $this->assertSame(0, Money::cents(null));
        $this->assertSame(12346, Money::units4('1.23456'));
        $this->assertSame('-0.05', Money::fromCents(-5));
        $this->assertSame('1.2346', Money::fromUnits4(12346));
        $this->assertSame(2, Money::divide(3, 2));
        $this->assertSame(-2, Money::divide(-3, 2));
        $this->assertSame(750, Money::percentOf(10000, '7.50'));
    }

    public function test_allocated_parts_add_up_to_the_amount(): void
    {
        $this->assertSame(100, array_sum(Money::allocate(100, [1, 1, 1])));
        $this->assertSame(['a' => 0, 'b' => 0], Money::allocate(100, ['a' => 0, 'b' => 0]));
    }

    public function test_text_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::cents('abc');
    }
}
