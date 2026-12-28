<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\InventoryMovement;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PaymentEvent;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login_from_every_admin_page(): void
    {
        foreach ($this->adminRoutes('GET') as $route) {
            $this->get($this->urlWithDummyIds($route))->assertRedirect(route('login'));
        }
    }

    public function test_customers_cannot_use_any_admin_route(): void
    {
        $this->actingAs(User::factory()->customer()->create());

        foreach ($this->adminRoutes() as $route) {
            $method = collect($route->methods())->reject(fn (string $m): bool => $m === 'HEAD')->first();
            $response = $this->call($method, $this->urlWithDummyIds($route));
            $this->assertContains($response->status(), [403, 404], $method.' '.$route->uri().' returned '.$response->status());
        }
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/orders')->assertForbidden();
    }

    public function test_admins_cannot_use_super_admin_routes(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['admin.payment-gateways.index', 'admin.administrators.index', 'admin.administrators.create', 'admin.activity-logs.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->post(route('admin.administrators.store'), ['name' => 'X', 'role' => 'super_admin'])->assertForbidden();
    }

    public function test_every_admin_page_renders_with_data(): void
    {
        $parameters = $this->createRecords();
        $this->actingAs(User::factory()->superAdmin()->create());

        foreach ($this->adminRoutes('GET') as $route) {
            $bindings = collect($route->parameterNames())->mapWithKeys(fn (string $name): array => [$name => $parameters[$name]])->all();
            $response = $this->get(route($route->getName(), $bindings));
            $this->assertSame(200, $response->getStatusCode(), $route->getName().': '.($response->baseResponse->exception ?? null)?->getMessage());
        }
    }

    public function test_every_admin_list_renders_when_empty_and_when_filtered(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        foreach ($this->adminRoutes('GET') as $route) {
            if (str_ends_with((string) $route->getName(), '.index')) {
                $query = $route->getName() === 'admin.reports.index' ? ['from' => ['x']] : ['q' => "o'neil%", 'status' => 'active', 'from' => ['x']];
                $response = $this->get(route($route->getName(), $query));
                $this->assertSame(200, $response->status(), $route->getName().': '.$response->exception?->getMessage());
            }
        }
    }

    public function test_regular_admin_sees_no_super_admin_links_or_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee(route('admin.payment-gateways.index'))
            ->assertDontSee(route('admin.administrators.index'));
        $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('Maintenance mode');
    }

    /**
     * @return list<RoutingRoute>
     */
    private function adminRoutes(?string $method = null): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => str_starts_with((string) $route->getName(), 'admin.'))
            ->filter(fn (RoutingRoute $route): bool => $method === null || in_array($method, $route->methods(), true))
            ->values()->all();
    }

    private function urlWithDummyIds(RoutingRoute $route): string
    {
        return '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
    }

    /**
     * @return array<string, int>
     */
    private function createRecords(): array
    {
        $customer = User::factory()->customer()->create();
        Address::factory()->for($customer)->create();
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create(['has_variants' => true]);
        $variant = ProductVariant::factory()->for($product)->create();
        $image = ProductImage::factory()->for($product)->create();
        InventoryMovement::factory()->create(['product_id' => $product->id]);
        $gateway = PaymentGateway::factory()->khalti()->create();
        $order = Order::factory()->paid()->for($customer)->create();
        OrderItem::factory()->for($order)->create(['product_id' => $product->id]);
        $payment = PaymentTransaction::factory()->paid()->create(['order_id' => $order->id, 'payment_gateway_id' => $gateway->id]);
        PaymentEvent::factory()->create(['payment_transaction_id' => $payment->id, 'order_id' => $order->id]);
        $return = ReturnRequest::factory()->create(['order_id' => $order->id, 'user_id' => $customer->id]);
        ActivityLog::factory()->create();
        Review::factory()->create(['product_id' => $product->id]);
        NewsletterSubscriber::factory()->create();
        $method = ShippingMethod::factory()->create();

        return [
            'customer' => $customer->id,
            'administrator' => User::factory()->admin()->create()->id,
            'category' => $category->id,
            'brand' => Brand::factory()->create()->id,
            'product' => $product->id,
            'variant' => $variant->id,
            'image' => $image->id,
            'order' => $order->id,
            'payment' => $payment->id,
            'return' => $return->id,
            'refund' => Refund::factory()->create(['order_id' => $order->id])->id,
            'coupon' => Coupon::factory()->create()->id,
            'banner' => Banner::factory()->create()->id,
            'page' => Page::factory()->create()->id,
            'faq' => Faq::factory()->create()->id,
            'blog_category' => BlogCategory::factory()->create()->id,
            'blog_post' => BlogPost::factory()->create()->id,
            'shipping_method' => $method->id,
            'shipping_zone' => ShippingZone::factory()->create(['shipping_method_id' => $method->id])->id,
            'contact_message' => ContactMessage::factory()->create()->id,
            'paymentGateway' => $gateway->id,
        ];
    }
}
