<?php

namespace Tests\Feature\Core;

use App\Models\Coupon;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_format_and_input_string_use_integer_paisa(): void
    {
        $this->assertSame('Rs. 1,500.00', Money::format(150000));
        $this->assertSame('Rs. 1,500', Money::format(150000, false));
        $this->assertSame('Rs. 0.05', Money::format(5));
        $this->assertSame('Rs. -12.34', Money::format(-1234));
        $this->assertSame('1500.00', Money::toInputString(150000));
        $this->assertSame('-0.05', Money::toInputString(-5));
    }

    public function test_to_gateway_string_round_trips_through_from_numeric_string(): void
    {
        foreach ([0, 5, 10, 99, 100, 105, 1000, 150000, 999999999] as $paisa) {
            $gatewayString = Money::toGatewayString($paisa);
            $this->assertSame($paisa, Money::fromNumericString($gatewayString), "Round-trip failed for {$paisa} paisa ({$gatewayString})");
            $this->assertMatchesRegularExpression('/^\d+(\.\d{1,2})?$/', $gatewayString);
        }

        $this->assertSame('1500', Money::toGatewayString(150000));
        $this->assertSame('1500.50', Money::toGatewayString(150050));
    }

    public function test_to_gateway_string_rejects_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toGatewayString(-1);
    }

    public function test_from_numeric_string_accepts_valid_formats(): void
    {
        $this->assertSame(150000, Money::fromNumericString('1500'));
        $this->assertSame(150000, Money::fromNumericString('1500.00'));
        $this->assertSame(150050, Money::fromNumericString('1,500.5'));
        $this->assertSame(100005, Money::fromNumericString(' 1 000.05 '));
        $this->assertSame(30, Money::fromNumericString(0.1 + 0.2));
        $this->assertSame(100000, Money::fromNumericString(1000));
        $this->assertSame(0, Money::fromNumericString('0.00'));
        $this->assertSame(100, Money::fromRupees('1'));
    }

    public function test_from_numeric_string_rejects_invalid_negative_and_over_precision(): void
    {
        foreach (['', '   ', '-1', '-0.01', '1.234', 'abc', '12abc', '1e3', '1,2,3.456', 'NaN', 'INF'] as $bad) {
            $this->assertNull(Money::fromNumericString($bad), "Expected rejection for '{$bad}'");
        }
        $this->assertNull(Money::fromNumericString(-1));
        $this->assertNull(Money::fromNumericString(PHP_INT_MAX));
        $this->assertNull(Money::fromNumericString(str_repeat('9', 16).'.00'));
    }

    public function test_float_addition_does_not_leak_into_paisa_math(): void
    {
        // 0.1 + 0.2 === 0.30000000000000004 in IEEE-754; Money uses integer paisa only.
        $a = Money::fromNumericString('0.10');
        $b = Money::fromNumericString('0.20');
        $sum = $a + $b;

        $this->assertSame(30, $sum);
        $this->assertSame('0.30', Money::toGatewayString($sum));
        $this->assertSame(150000, (100000 + 50000) - 0);
    }

    public function test_percentage_coupon_uses_intdiv_and_respects_max_cap(): void
    {
        $coupon = Coupon::create([
            'code' => 'SAVE15',
            'type' => 'percentage',
            'value' => 15,
            'min_order_amount' => 0,
            'max_discount_amount' => 20000,
            'is_active' => true,
        ]);

        $this->assertSame(15000, $coupon->discountFor(100000));
        $this->assertSame(20000, $coupon->discountFor(200000), 'Capped at max_discount_amount');
        $this->assertSame(1, Coupon::create([
            'code' => 'TINY1',
            'type' => 'percentage',
            'value' => 1,
            'min_order_amount' => 0,
            'is_active' => true,
        ])->discountFor(199), 'intdiv truncates without float rounding');
    }

    public function test_fixed_coupon_is_capped_by_subtotal(): void
    {
        $coupon = Coupon::create([
            'code' => 'FLAT500',
            'type' => 'fixed',
            'value' => 50000,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $this->assertSame(50000, $coupon->discountFor(100000));
        $this->assertSame(30000, $coupon->discountFor(30000));
        $this->assertSame(0, $coupon->discountFor(0));
    }
}
