<?php

namespace Tests\Feature\Store;

use App\Http\Requests\Customer\ReturnStoreRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $stranger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->customer()->create();
        $this->stranger = User::factory()->customer()->create();
    }

    public function test_account_pages_render_and_need_a_login(): void
    {
        $pages = ['/dashboard', '/account/orders', '/account/returns', '/account/addresses', '/account/addresses/create', '/account/reviews', '/account/sessions', '/profile', '/notifications', '/notifications/preferences', '/wishlist'];

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }
        $this->deliveredOrder();
        $this->actingAs($this->customer);
        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_customer_sees_own_order_and_invoice_but_nobody_elses(): void
    {
        $order = $this->deliveredOrder();
        $urls = [route('account.orders.show', $order), route('account.orders.invoice', $order), route('orders.confirmation', $order), route('account.returns.create', $order)];

        foreach ($urls as $url) {
            $this->actingAs($this->customer)->get($url)->assertOk();
            $this->actingAs($this->stranger)->get($url)->assertForbidden();
        }
        $this->assertStringStartsWith('%PDF', $this->actingAs($this->customer)->get($urls[1])->getContent());
    }

    public function test_unpaid_order_can_be_cancelled_by_its_owner_only(): void
    {
        $order = Order::factory()->cod()->for($this->customer)->create(['status' => 'pending', 'payment_status' => 'pending']);

        $this->actingAs($this->stranger)->post(route('account.orders.cancel', $order), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->customer)->post(route('account.orders.cancel', $order), ['reason' => 'Changed my mind'])->assertSessionHas('success');

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_addresses_can_be_managed_by_their_owner_only(): void
    {
        $data = ['label' => 'Office', 'full_name' => 'Asha Rai', 'phone' => '984-1234567', 'province' => 'Bagmati', 'district' => 'Lalitpur', 'municipality' => 'Lalitpur', 'ward_number' => '3', 'street' => 'Pulchowk', 'is_default' => 1];
        $this->actingAs($this->customer)->post(route('account.addresses.store'), $data)->assertSessionHasNoErrors();
        $address = $this->customer->addresses()->sole();
        $this->assertSame('9841234567', $address->phone);
        $this->assertTrue($address->is_default);
        $this->post(route('account.addresses.store'), [...$data, 'phone' => '123', 'province' => 'Mars'])->assertSessionHasErrors(['phone', 'province']);

        $this->actingAs($this->stranger);
        $this->get(route('account.addresses.edit', $address))->assertForbidden();
        $this->put(route('account.addresses.update', $address), $data)->assertForbidden();
        $this->delete(route('account.addresses.destroy', $address))->assertForbidden();
        $this->assertModelExists($address);
    }

    public function test_only_a_buyer_with_a_delivered_order_can_review_once_and_reviews_wait_for_approval(): void
    {
        $order = $this->deliveredOrder();
        $product = $order->items->first()->product;
        $review = ['rating' => 5, 'comment' => 'Works very well for me.'];

        $this->actingAs($this->stranger)->post(route('account.reviews.store', $product), $review)->assertSessionHasErrors();
        $this->actingAs($this->customer)->post(route('account.reviews.store', $product), $review)->assertSessionHasNoErrors();
        $this->post(route('account.reviews.store', $product), $review)->assertSessionHasErrors();

        $saved = Review::sole();
        $this->assertFalse($saved->is_approved);
        $this->get($product->url())->assertDontSee('Works very well for me.');
        $this->actingAs($this->stranger)->delete(route('account.reviews.destroy', $saved))->assertForbidden();
    }

    public function test_return_request_is_priced_by_the_server(): void
    {
        $order = $this->deliveredOrder();
        $item = $order->items->first();

        $this->actingAs($this->customer)->post(route('account.returns.store', $order), [
            'quantities' => [$item->id => 1], 'reason' => ReturnStoreRequest::REASONS[0], 'resolution' => 'refund', 'refund_amount' => 99999999,
        ])->assertSessionHasNoErrors();

        $return = ReturnRequest::sole();
        $this->assertSame($item->unit_price, $return->refund_amount);
        $this->get(route('account.returns.show', $return))->assertOk();
        $this->actingAs($this->stranger)->get(route('account.returns.show', $return))->assertForbidden();
    }

    public function test_order_tracking_needs_matching_contact_details(): void
    {
        $order = $this->deliveredOrder();

        $this->post(route('order-tracking.show'), ['order_number' => $order->order_number, 'contact' => 'wrong@example.com'])->assertOk()->assertDontSee('Order '.$order->order_number);
        $this->post(route('order-tracking.show'), ['order_number' => $order->order_number, 'contact' => $order->customer_email])->assertOk()->assertSee('Order '.$order->order_number);
    }

    private function deliveredOrder(): Order
    {
        $order = Order::factory()->cod()->for($this->customer)->create(['status' => 'delivered', 'payment_status' => 'paid', 'paid_at' => now(), 'delivered_at' => now()->subDay()]);
        OrderItem::factory()->for($order)->create(['product_id' => Product::factory()->create()->id, 'quantity' => 2, 'unit_price' => 20000, 'total_price' => 40000]);

        return $order->fresh('items.product');
    }
}
