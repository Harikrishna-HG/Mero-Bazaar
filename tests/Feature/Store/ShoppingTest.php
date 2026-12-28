<?php

namespace Tests\Feature\Store;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShoppingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private ShippingMethod $method;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->customer()->create();
        PaymentGateway::factory()->cod()->create(['is_enabled' => true]);
        $this->method = ShippingMethod::factory()->create(['base_rate' => 10000, 'is_active' => true]);
    }

    public function test_guest_cart_can_be_changed_and_is_kept_after_login(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5, 'base_price' => 20000]);

        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])->assertSessionHas('success');
        $this->get(route('cart.index'))->assertSee($product->name)->assertSee('Rs. 400.00');
        $this->post('/login', ['email' => $this->customer->email, 'password' => 'password']);

        $item = $this->customer->cart()->first()->items()->sole();
        $this->assertSame(2, $item->quantity);
        $this->patch(route('cart.update', $item->id), ['quantity' => 3]);
        $this->assertSame(3, $item->fresh()->quantity);
        $this->delete(route('cart.destroy', $item->id));
        $this->assertModelMissing($item);
    }

    public function test_cart_refuses_more_than_the_stock_and_unavailable_products(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);
        $draft = Product::factory()->draft()->create();

        $this->actingAs($this->customer);
        $this->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 3])->assertSessionHasErrors();
        $this->post(route('cart.store'), ['product_id' => $draft->id])->assertSessionHasErrors();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_customer_cannot_change_another_customers_cart(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => $product->id]);
        $item = $this->customer->cart()->first()->items()->sole();

        $this->flushSession();
        $this->actingAs(User::factory()->customer()->create())->patch(route('cart.update', $item->id), ['quantity' => 4]);
        $this->delete(route('cart.destroy', $item->id));

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_wishlist_add_move_and_remove(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->post(route('wishlist.store', $product))->assertRedirect(route('login'));

        $this->actingAs($this->customer);
        $this->post(route('wishlist.store', $product));
        $this->post(route('wishlist.store', $product));
        $this->assertDatabaseCount('wishlists', 1);
        $this->get(route('wishlist.index'))->assertSee($product->name);
        $this->post(route('wishlist.move-to-cart', $product));
        $this->assertDatabaseCount('wishlists', 0);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id]);
    }

    public function test_cod_checkout_ignores_submitted_prices_and_reserves_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5, 'base_price' => 20000]);
        $address = Address::factory()->for($this->customer)->create();
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2, 'price' => 1]);
        $this->get(route('checkout.index'))->assertOk()->assertSee($product->name);

        $response = $this->post(route('checkout.store'), $this->checkoutData($address, ['total_amount' => 1, 'subtotal' => 1]));

        $order = Order::sole();
        $response->assertRedirect(route('orders.confirmation', $order));
        $this->assertSame([40000, 10000, 50000], [$order->subtotal, $order->shipping_amount, $order->total_amount]);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('cart_items', 0);
        $this->get(route('orders.confirmation', $order))->assertOk()->assertSee($order->order_number);
    }

    public function test_submitting_checkout_twice_creates_one_order(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $data = $this->checkoutData(Address::factory()->for($this->customer)->create());
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => $product->id]);

        $this->post(route('checkout.store'), $data);
        $this->post(route('checkout.store'), $data)->assertRedirect(route('orders.confirmation', Order::sole()));

        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_checkout_rejects_missing_details_a_foreign_address_and_disabled_gateways(): void
    {
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => Product::factory()->create(['stock_quantity' => 5])->id]);

        $this->post(route('checkout.store'), ['idempotency_key' => (string) Str::uuid()])
            ->assertSessionHasErrors(['full_name', 'phone', 'province', 'shipping_method_id', 'payment_method']);
        $this->post(route('checkout.store'), $this->checkoutData(Address::factory()->create()))->assertSessionHasErrors('address_id');
        $this->post(route('checkout.store'), $this->checkoutData(Address::factory()->for($this->customer)->create(), ['payment_method' => 'esewa']))->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_fails_cleanly_when_stock_ran_out(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 1]);
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => $product->id]);
        $product->update(['stock_quantity' => 0]);

        $this->post(route('checkout.store'), $this->checkoutData(Address::factory()->for($this->customer)->create()))->assertSessionHasErrors();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(0, $product->fresh()->stock_quantity);
    }

    public function test_variant_products_need_a_choice_and_use_the_variant_price(): void
    {
        $product = Product::factory()->create(['has_variants' => true, 'base_price' => 20000]);
        $variant = ProductVariant::factory()->for($product)->create(['price' => 35000, 'stock_quantity' => 3, 'is_active' => true]);

        $this->actingAs($this->customer);
        $this->post(route('cart.store'), ['product_id' => $product->id])->assertSessionHasErrors();
        $this->post(route('cart.store'), ['product_id' => $product->id, 'variant_id' => $variant->id]);
        $this->get(route('cart.index'))->assertSee($variant->name)->assertSee('Rs. 350.00');
    }

    public function test_coupon_can_be_applied_and_is_used_by_the_order(): void
    {
        Coupon::factory()->create(['code' => 'SAVE10', 'type' => 'percentage', 'value' => 10, 'min_order_amount' => 0, 'max_discount_amount' => null, 'is_active' => true, 'starts_at' => null, 'expires_at' => null, 'usage_limit' => null, 'used_count' => 0]);
        $product = Product::factory()->create(['stock_quantity' => 5, 'base_price' => 100000]);
        $this->actingAs($this->customer)->post(route('cart.store'), ['product_id' => $product->id]);

        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'NOPE'])->assertSessionHasErrors('coupon_code');
        $this->post(route('cart.coupon.apply'), ['coupon_code' => 'save10'])->assertSessionHas('success');
        $this->post(route('checkout.store'), $this->checkoutData(Address::factory()->for($this->customer)->create()));

        $this->assertSame(10000, Order::sole()->discount_amount);
        $this->assertDatabaseHas('coupons', ['code' => 'SAVE10', 'used_count' => 1]);
    }

    public function test_deactivated_customer_cannot_check_out(): void
    {
        $this->customer->forceFill(['is_active' => false])->save();

        $this->actingAs($this->customer)->get(route('checkout.index'))->assertRedirect(route('login'));
    }

    private function checkoutData(Address $address, array $extra = []): array
    {
        return [
            'idempotency_key' => (string) Str::uuid(), 'address_id' => $address->id,
            'shipping_method_id' => $this->method->id, 'payment_method' => 'cod', ...$extra,
        ];
    }
}
