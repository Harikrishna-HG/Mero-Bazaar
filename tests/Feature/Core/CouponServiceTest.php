<?php

namespace Tests\Feature\Core;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use CoreTestHelpers;
    use RefreshDatabase;

    public function test_check_normalizes_code_and_computes_integer_discounts(): void
    {
        $coupon = Coupon::create([
            'code' => 'SAVE20',
            'type' => 'percentage',
            'value' => 20,
            'min_order_amount' => 50000,
            'max_discount_amount' => 25000,
            'per_user_limit' => null,
            'is_active' => true,
        ]);

        $result = app(CouponService::class)->check('  save20  ', null, 100000);
        $this->assertTrue($result['valid']);
        $this->assertSame($coupon->id, $result['coupon']?->id);
        $this->assertSame(20000, $result['discount']);

        $capped = app(CouponService::class)->check('SAVE20', null, 200000);
        $this->assertTrue($capped['valid']);
        $this->assertSame(25000, $capped['discount']);
    }

    public function test_check_rejects_blank_inactive_and_missing_codes(): void
    {
        $service = app(CouponService::class);
        $this->assertFalse($service->check('', null, 100000)['valid']);
        $this->assertFalse($service->check('NOPE', null, 100000)['valid']);

        Coupon::create([
            'code' => 'OFF',
            'type' => 'fixed',
            'value' => 10000,
            'is_active' => false,
        ]);
        $this->assertFalse($service->check('OFF', null, 100000)['valid']);
    }

    public function test_check_enforces_schedule_and_minimum_order(): void
    {
        $coupon = Coupon::create([
            'code' => 'TIMED',
            'type' => 'fixed',
            'value' => 10000,
            'min_order_amount' => 100000,
            'starts_at' => now()->addDay(),
            'expires_at' => now()->addDays(5),
            'per_user_limit' => null,
            'is_active' => true,
        ]);

        $service = app(CouponService::class);
        $this->assertFalse($service->check('TIMED', null, 200000)['valid'], 'Future schedule rejected');

        $coupon->update(['starts_at' => now()->subDay(), 'expires_at' => now()->subHour()]);
        $this->assertFalse($service->check('TIMED', null, 200000)['valid'], 'Expired schedule rejected');

        $coupon->update(['expires_at' => now()->addDay()]);
        $tooSmall = $service->check('TIMED', null, 50000);
        $this->assertFalse($tooSmall['valid']);
        $this->assertStringContainsString('Minimum order amount', $tooSmall['message']);
    }

    public function test_check_enforces_global_usage_limit(): void
    {
        $coupon = Coupon::create([
            'code' => 'LIMITED',
            'type' => 'fixed',
            'value' => 5000,
            'usage_limit' => 2,
            'used_count' => 2,
            'per_user_limit' => null,
            'is_active' => true,
        ]);

        $result = app(CouponService::class)->check('LIMITED', null, 100000);
        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('usage limit', $result['message']);
    }

    public function test_check_enforces_per_user_limit_only_for_non_cancelled_orders(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $gateway = $this->makeGateway('cod');
        $coupon = Coupon::create([
            'code' => 'ONCE',
            'type' => 'fixed',
            'value' => 5000,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        $service = app(CouponService::class);
        $guest = $service->check('ONCE', null, 100000);
        $this->assertFalse($guest['valid'], 'Guest blocked when login required');

        $usedOrder = $this->makeOrder($user, $gateway, ['status' => 'confirmed']);
        $cancelledOrder = $this->makeOrder($other, $gateway, ['status' => 'cancelled']);
        CouponUsage::create(['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $usedOrder->id, 'discount_amount' => 5000]);
        CouponUsage::create(['coupon_id' => $coupon->id, 'user_id' => $other->id, 'order_id' => $cancelledOrder->id, 'discount_amount' => 5000]);

        $this->assertFalse($service->check('ONCE', $user->id, 100000)['valid']);
        $this->assertTrue($service->check('ONCE', $other->id, 100000)['valid'], 'Cancelled usage does not consume user limit');
    }

    public function test_redeem_is_idempotent_per_order_and_decrements_only_on_release(): void
    {
        $user = $this->makeUser();
        $gateway = $this->makeGateway('cod');
        $coupon = Coupon::create([
            'code' => 'FLAT',
            'type' => 'fixed',
            'value' => 10000,
            'usage_limit' => 1,
            'per_user_limit' => null,
            'is_active' => true,
        ]);
        $order = $this->makeOrder($user, $gateway);
        $service = app(CouponService::class);

        $service->redeem($coupon, $order, 10000);
        $service->redeem($coupon, $order, 10000);

        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::where('coupon_id', $coupon->id)->count());
        $this->assertSame(10000, CouponUsage::firstOrFail()->discount_amount);

        $otherOrder = $this->makeOrder($user, $gateway);
        try {
            $service->redeem($coupon, $otherOrder, 10000);
            $this->fail('Expected ValidationException when usage_limit exhausted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }
        $this->assertSame(1, $coupon->fresh()->used_count);

        $service->releaseForOrder($order);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
        $service->releaseForOrder($order);
        $this->assertSame(0, $coupon->fresh()->used_count, 'Repeated release never decrements below zero');
    }

    public function test_discount_never_exceeds_subtotal_and_percentage_truncates(): void
    {
        $percent = Coupon::create(['code' => 'P33', 'type' => 'percentage', 'value' => 33, 'is_active' => true]);
        $fixed = Coupon::create(['code' => 'BIG', 'type' => 'fixed', 'value' => 999999, 'is_active' => true]);

        $this->assertSame(33, $percent->discountFor(100));
        $this->assertSame(100, $fixed->discountFor(100));
        $this->assertSame(0, $percent->discountFor(0));
    }
}
