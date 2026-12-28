<?php

namespace Tests\Feature\Core;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Services\CheckoutService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutServiceTest extends TestCase
{
    use CoreTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->setUpCore();
        Notification::fake();
    }

    protected function tearDown(): void
    {
        settings()->forget();
        parent::tearDown();
    }

    public function test_cod_checkout_uses_server_prices_and_converts_reservation_once(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['base_price' => 100000, 'stock_quantity' => 10, 'sold_count' => 0]);
        $cart = $this->seedCart($user, $product, 2, 1); // tampered client price ignored
        settings()->set('free_shipping_threshold', 500000, 'integer');
        app(SettingsService::class)->forget();

        $order = app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'shipping_method_id' => $method->id,
            'payment_method' => 'cod',
        ]), 'idem-cod-1');

        $this->assertSame('confirmed', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(200000, $order->subtotal);
        $this->assertSame(10000, $order->shipping_amount);
        $this->assertSame(0, $order->tax_amount);
        $this->assertSame(210000, $order->total_amount);
        $this->assertFalse($order->stock_reserved);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(100000, $order->items()->firstOrFail()->unit_price);
        $this->assertSame(8, $product->fresh()->stock_quantity, 'Stock decremented exactly once');
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertSame('converted', StockReservation::firstOrFail()->status);
        $this->assertSame(0, CartItem::where('cart_id', $cart->id)->count(), 'Cart cleared after order');
        $this->assertSame(1, $order->paymentTransactions()->count());
        Notification::assertSentTo($user, OrderPlacedNotification::class);
    }

    public function test_online_checkout_keeps_stock_reserved_until_payment_is_verified(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('esewa', ['merchant_id' => 'EPAYTEST', 'secret_key' => 'test-secret']);
        $method = $this->makeShippingMethod(['base_rate' => 5000]);
        $product = $this->makeProduct(['base_price' => 100000, 'stock_quantity' => 10, 'sold_count' => 0]);
        $this->seedCart($user, $product, 2);
        settings()->set('free_shipping_threshold', 500000, 'integer');
        app(SettingsService::class)->forget();

        $order = app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'shipping_method_id' => $method->id,
            'payment_method' => 'esewa',
        ]), 'idem-esewa-1');

        $this->assertSame('pending', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertTrue($order->stock_reserved);
        $this->assertNotNull($order->reserved_until);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(0, $product->fresh()->sold_count);
        $this->assertSame('active', StockReservation::firstOrFail()->status);
        $tx = $order->paymentTransactions()->firstOrFail();
        $this->assertSame('pending', $tx->status);
        $this->assertSame(205000, $tx->amount);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9-]+$/', (string) $tx->transaction_uuid);
        $this->assertSame('idem-esewa-1', $tx->idempotency_key);
    }

    public function test_idempotency_key_returns_same_order_without_double_reserving(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['base_price' => 100000, 'stock_quantity' => 10, 'sold_count' => 0]);
        $this->seedCart($user, $product, 2);
        settings()->set('free_shipping_threshold', 500000, 'integer');
        app(SettingsService::class)->forget();

        $data = $this->addressData(['shipping_method_id' => $method->id, 'payment_method' => 'cod']);
        $service = app(CheckoutService::class);
        $first = $service->placeOrder($user, $data, 'same-key');
        $second = $service->placeOrder($user, $data, 'same-key');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, StockReservation::count());
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(2, $product->fresh()->sold_count);
        $this->assertContains($first->id, session('checkout_order_ids', []));
    }

    public function test_idempotency_key_cannot_be_reused_by_another_customer(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);
        $data = $this->addressData(['shipping_method_id' => $method->id, 'payment_method' => 'cod']);

        app(CheckoutService::class)->placeOrder($user, $data, 'private-key');

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->placeOrder($other, $data, 'private-key');
    }

    public function test_coupon_is_validated_and_redeemed_with_integer_totals(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['base_price' => 100000, 'stock_quantity' => 10]);
        $this->seedCart($user, $product, 2);
        $coupon = Coupon::create([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 100000,
            'max_discount_amount' => 15000,
            'usage_limit' => 5,
            'per_user_limit' => null,
            'is_active' => true,
        ]);
        settings()->putMany([
            'free_shipping_threshold' => 500000,
            'tax_enabled' => true,
            'tax_rate_bps' => 1300,
        ], 'checkout');
        app(SettingsService::class)->forget();

        $order = app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'shipping_method_id' => $method->id,
            'payment_method' => 'cod',
            'coupon_code' => 'save10',
        ]), 'coupon-key');

        $this->assertSame(200000, $order->subtotal);
        $this->assertSame(15000, $order->discount_amount);
        $this->assertSame('SAVE10', $order->coupon_code);
        $this->assertSame(24050, $order->tax_amount, '13% in bps on taxable amount (intdiv)');
        $this->assertSame(10000, $order->shipping_amount);
        $this->assertSame(219050, $order->total_amount);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame(1, CouponUsage::where('order_id', $order->id)->count());
    }

    public function test_invalid_coupon_fails_before_order_creation(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);

        try {
            app(CheckoutService::class)->placeOrder($user, $this->addressData([
                'shipping_method_id' => $method->id,
                'payment_method' => 'cod',
                'coupon_code' => 'UNKNOWN',
            ]), 'bad-coupon');
            $this->fail('Expected ValidationException for unknown coupon.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('coupon_code', $e->errors());
        }
        $this->assertSame(0, Order::count());
        $this->assertSame(1, CartItem::count(), 'Cart untouched on validation failure');
    }

    public function test_address_id_is_scoped_to_authenticated_user(): void
    {
        $user = $this->makeUser();
        $stranger = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);
        $foreignAddress = $this->makeAddress($stranger);

        try {
            app(CheckoutService::class)->placeOrder($user, $this->addressData([
                'address_id' => $foreignAddress->id,
                'shipping_method_id' => $method->id,
                'payment_method' => 'cod',
            ]), 'idor-key');
            $this->fail('Expected ValidationException for foreign address.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('address_id', $e->errors());
        }
        $this->assertSame(0, Order::count());

        $own = $this->makeAddress($user);
        $order = app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'address_id' => $own->id,
            'shipping_method_id' => $method->id,
            'payment_method' => 'cod',
        ]), 'own-address-key');
        $this->assertSame('Kathmandu', $order->shipping_address['district']);
    }

    public function test_invalid_province_and_unavailable_shipping_are_rejected(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $this->makeShippingZone($method, ['name' => 'Bagmati', 'province' => 'Bagmati', 'rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);
        $service = app(CheckoutService::class);

        try {
            $service->placeOrder($user, $this->addressData([
                'province' => 'Atlantis',
                'shipping_method_id' => $method->id,
                'payment_method' => 'cod',
            ]), 'bad-province');
            $this->fail('Expected ValidationException for invalid province.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('province', $e->errors());
        }

        $this->expectException(ValidationException::class);
        $service->placeOrder($user, $this->addressData([
            'province' => 'Koshi',
            'district' => 'Morang',
            'shipping_method_id' => $method->id,
            'payment_method' => 'cod',
        ]), 'bad-shipping');
    }

    public function test_disabled_payment_gateway_is_rejected(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $this->makeGateway('khalti', ['is_enabled' => false]);
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'shipping_method_id' => $method->id,
            'payment_method' => 'khalti',
        ]), 'disabled-gateway');
    }

    public function test_insufficient_stock_rolls_back_order_and_keeps_cart(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 4);
        $product->update(['stock_quantity' => 1]);

        try {
            app(CheckoutService::class)->placeOrder($user, $this->addressData([
                'shipping_method_id' => $method->id,
                'payment_method' => 'cod',
            ]), 'stock-fail');
            $this->fail('Expected ValidationException for insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cart', $e->errors());
        }
        $this->assertSame(0, Order::count());
        $this->assertSame(0, StockReservation::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
        $this->assertSame(1, CartItem::count());
    }

    public function test_save_address_creates_default_address_for_first_order(): void
    {
        $user = $this->makeUser();
        $this->makeGateway('cod');
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $this->seedCart($user, $product, 1);

        app(CheckoutService::class)->placeOrder($user, $this->addressData([
            'shipping_method_id' => $method->id,
            'payment_method' => 'cod',
            'save_address' => true,
        ]), 'save-address');

        $this->assertSame(1, $user->addresses()->count());
        $this->assertTrue($user->addresses()->firstOrFail()->is_default);
    }

    private function seedCart(User $user, Product $product, int $quantity, int $unitPrice = 100000): Cart
    {
        $this->actingAs($user);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
        ]);

        return $cart;
    }

    private function addressData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Bishal Thapa',
            'phone' => '9851012345',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'municipality' => 'Kathmandu',
            'ward_number' => '12',
            'street' => 'Thamel Road',
        ], $overrides);
    }
}
