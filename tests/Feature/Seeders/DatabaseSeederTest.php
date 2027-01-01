<?php

namespace Tests\Feature\Seeders;

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Faq;
use App\Models\InventoryMovement;
use App\Models\NewsletterSubscriber;
use App\Models\NotificationPreference;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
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
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\SettingsService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StoreSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_exact_expected_counts_and_safe_defaults(): void
    {
        $this->seed();

        $this->assertSame(1, User::where('role', 'super_admin')->count());
        $this->assertSame(2, User::where('role', 'admin')->count());
        $this->assertSame(10, User::where('role', 'customer')->count());
        $this->assertSame(10, Category::count());
        $this->assertSame(8, Brand::count());
        $this->assertSame(40, Product::count());
        $this->assertSame(20, Order::count());
        $this->assertSame(10, Review::where('is_approved', true)->count());
        $this->assertSame(10, Review::count());
        $this->assertSame(5, Coupon::count());

        $esewa = PaymentGateway::where('code', 'esewa')->firstOrFail();
        $khalti = PaymentGateway::where('code', 'khalti')->firstOrFail();
        $cod = PaymentGateway::where('code', 'cod')->firstOrFail();

        $this->assertFalse($esewa->is_enabled);
        $this->assertTrue($esewa->is_sandbox);
        $this->assertNull($esewa->merchant_id);
        $this->assertNull($esewa->secret_key);

        $this->assertFalse($khalti->is_enabled);
        $this->assertTrue($khalti->is_sandbox);
        $this->assertNull($khalti->merchant_id);
        $this->assertNull($khalti->secret_key);

        $this->assertTrue($cod->is_enabled);
        $this->assertTrue($cod->is_default);
        $this->assertNull($cod->secret_key);
        $this->assertSame(3, PaymentGateway::count());

        $this->assertFalse(settings()->boolean('store_maintenance_mode'));
        $this->assertFalse(settings()->boolean('tax_enabled'));
        $this->assertSame(500000, settings()->integer('free_shipping_threshold'));
        $this->assertSame(1300, settings()->integer('tax_rate_bps'));
        $this->assertSame(7, settings()->integer('return_window_days'));
        $this->assertSame(30, settings()->integer('reservation_ttl_minutes'));
        $this->assertSame('Mero Bazaar', settings()->get('store_name'));
        $this->assertSame('NPR', settings()->get('currency'));

        $this->assertSame(40, Product::published()->count());
        $this->assertSame(10, Address::count());
        $this->assertSame(10, User::where('role', 'customer')->whereHas('addresses')->count());
        $this->assertSame(80, ProductImage::count());
        $this->assertSame(80, ProductImage::where('is_primary', true)->count() * 2);
        $this->assertSame(3, ShippingMethod::count());
        $this->assertSame(12, ShippingZone::count());
        $this->assertSame(13, NotificationPreference::count());
        $this->assertSame(6, DB::table('notifications')->count());
        $this->assertGreaterThanOrEqual(5, ActivityLog::count());
        $this->assertSame(1, ReturnRequest::where('status', 'requested')->count());
        $this->assertSame(10, Faq::where('is_active', true)->count());
        $this->assertSame(6, BlogPost::published()->count());
        $this->assertSame(4, BlogCategory::count());
        $this->assertSame(3, Banner::active()->count());
        $this->assertSame(6, Page::published()->count());
        $this->assertSame(5, NewsletterSubscriber::active()->count());
        $this->assertSame(5, NewsletterSubscriber::count());
        $this->assertSame(2, ContactMessage::count());
        $this->assertSame(1, ContactMessage::where('status', 'new')->count());
        $this->assertSame(1, ContactMessage::where('status', 'replied')->count());

        foreach (NewsletterSubscriber::pluck('token') as $token) {
            $this->assertSame(64, strlen($token));
        }

        $this->assertSame(
            ['BIGSAVE25', 'DASHAIN15', 'FLAT500', 'NEWYEAR200', 'WELCOME10'],
            Coupon::orderBy('code')->pluck('code')->all()
        );
        $this->assertSame(5, Coupon::where('is_active', true)->where('starts_at', '<=', now())->where('expires_at', '>=', now())->count());

        foreach (Product::all() as $product) {
            $this->assertIsInt($product->base_price);
            $this->assertGreaterThan(0, $product->base_price);
            $this->assertLessThanOrEqual(14500000, $product->base_price);
            $this->assertIsArray($product->specifications);
            if ($product->compare_price !== null) {
                $this->assertGreaterThanOrEqual($product->base_price, $product->compare_price);
            }
        }

        foreach (Review::all() as $review) {
            $product = $review->product;
            $this->assertGreaterThan(0, (float) $product->rating_avg);
            $this->assertSame(1, (int) $product->rating_count);
        }

        $superAdmin = User::where('email', 'superadmin@merobazaar.com.np')->firstOrFail();
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue(Hash::check('password', $superAdmin->password));
        foreach (['admin@merobazaar.com.np', 'ops@merobazaar.com.np'] as $email) {
            $this->assertTrue(User::where('email', $email)->firstOrFail()->isAdmin());
        }
    }

    public function test_seeder_maintains_stock_invariants_and_reservation_accounting(): void
    {
        $this->seed();

        $products = Product::with('variants')->get();
        $this->assertCount(40, $products);

        $variantProducts = 0;
        foreach ($products as $product) {
            $this->assertGreaterThanOrEqual(0, (int) $product->stock_quantity, 'Negative parent stock: '.$product->sku);

            foreach ($product->variants as $variant) {
                $this->assertGreaterThanOrEqual(0, (int) $variant->stock_quantity, 'Negative variant stock: '.$variant->sku);
            }

            if ($product->has_variants) {
                $variantProducts++;
                $this->assertGreaterThanOrEqual(2, $product->variants->count());
                $this->assertSame(
                    (int) $product->variants->where('is_active', true)->sum('stock_quantity'),
                    (int) $product->stock_quantity,
                    'Variant stock sum mismatch for '.$product->sku
                );
            }
        }

        $this->assertSame(8, $variantProducts);

        // Every reservation/movement pair should be internally consistent.
        $this->assertGreaterThan(0, StockReservation::count());
        $this->assertGreaterThan(0, InventoryMovement::where('type', 'reservation')->count());
        $this->assertSame(2, Order::where('status', 'cancelled')->count());
        $this->assertSame(4, Order::where('status', 'pending')->where('stock_reserved', true)->count());
        $this->assertSame(0, Order::where('status', '!=', 'pending')->where('stock_reserved', true)->count());
        foreach (Order::where('status', 'pending')->where('stock_reserved', true)->get() as $pending) {
            $this->assertNotNull($pending->reserved_until);
            $this->assertTrue($pending->reserved_until->isFuture());
            $this->assertGreaterThan(0, StockReservation::where('order_id', $pending->id)->where('status', 'active')->count());
        }
        foreach (Order::where('status', 'cancelled')->get() as $cancelled) {
            $this->assertFalse($cancelled->stock_reserved);
            $this->assertSame(0, StockReservation::where('order_id', $cancelled->id)->where('status', 'active')->count());
            $this->assertGreaterThan(0, InventoryMovement::where('order_id', $cancelled->id)->where('type', 'release')->count());
        }

        // Payment and shipment records mirror order states.
        $this->assertGreaterThan(0, PaymentTransaction::where('status', 'paid')->count());
        $this->assertGreaterThan(0, PaymentEvent::count());

        // No demo wallet payment may look like the real gateway verified it.
        $this->assertSame(0, PaymentTransaction::whereNotNull('verified_at')
            ->whereHas('gateway', fn ($query) => $query->whereIn('code', ['esewa', 'khalti']))->count());
        $this->assertGreaterThan(0, Shipment::count());
        $this->assertSame(1, Refund::count());
        $this->assertGreaterThanOrEqual(20, OrderItem::whereIn('order_id', Order::pluck('id'))->count());
        $this->assertGreaterThanOrEqual(20, OrderStatusHistory::count());
        $this->assertGreaterThan(0, CouponUsage::count());
    }

    public function test_seeder_uses_only_local_existing_images_and_valid_nepal_provinces(): void
    {
        $this->seed();

        $imagePaths = array_merge(
            Category::pluck('image')->filter()->all(),
            Brand::pluck('logo')->filter()->all(),
            ProductImage::pluck('path')->filter()->all(),
            Banner::pluck('image')->filter()->all(),
            Banner::pluck('mobile_image')->filter()->all(),
            BlogPost::pluck('featured_image')->filter()->all(),
            ProductVariant::pluck('image')->filter()->all(),
            OrderItem::pluck('image')->filter()->all()
        );

        $this->assertGreaterThan(80, count($imagePaths));

        foreach ($imagePaths as $path) {
            $this->assertIsString($path);
            $this->assertStringStartsNotWith('http', $path);
            $this->assertTrue(Storage::disk('public')->exists($path), 'Missing local image: '.$path);
        }

        $provinces = Address::pluck('province')->unique()->values()->all();
        sort($provinces);
        $expected = Address::PROVINCES;
        sort($expected);
        $this->assertSame($expected, $provinces);

        foreach (Order::pluck('shipping_address') as $snapshot) {
            $this->assertContains($snapshot['province'], Address::PROVINCES);
        }
    }

    public function test_seeder_is_idempotent_when_run_twice(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, User::where('role', 'super_admin')->count());
        $this->assertSame(2, User::where('role', 'admin')->count());
        $this->assertSame(10, User::where('role', 'customer')->count());
        $this->assertSame(10, Category::count());
        $this->assertSame(8, Brand::count());
        $this->assertSame(40, Product::count());
        $this->assertSame(20, Order::count());
        $this->assertSame(10, Review::count());
        $this->assertSame(5, Coupon::count());
        $this->assertSame(3, PaymentGateway::count());
        $this->assertFalse(settings()->boolean('tax_enabled'));
        $this->assertSame(500000, settings()->integer('free_shipping_threshold'));
    }

    public function test_key_factory_states_and_common_factories_persist_cleanly(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $unverified = User::factory()->unverified()->create();
        $inactive = User::factory()->inactive()->create();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('super_admin', $superAdmin->role);
        $this->assertNull($unverified->email_verified_at);
        $this->assertFalse($inactive->is_active);

        $this->assertTrue(Hash::check('password', $admin->password));
        $this->assertMatchesRegularExpression('/^9[678]\d{8}$/', (string) $admin->phone);

        $product = Product::factory()->create();
        $this->assertSame('published', $product->status);
        $this->assertGreaterThan(0, $product->stock_quantity);
        $this->assertIsInt($product->base_price);

        $this->assertSame('draft', Product::factory()->draft()->create()->status);
        $this->assertSame(0, Product::factory()->outOfStock()->create()->stock_quantity);
        $this->assertTrue(Product::factory()->featured()->create()->is_featured);

        $order = Order::factory()->cod()->create();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->status);
        $this->assertSame($order->subtotal - $order->discount_amount + $order->shipping_amount + $order->tax_amount, $order->total_amount);

        $this->assertSame('paid', Order::factory()->paid()->create()->payment_status);
        $this->assertSame('cancelled', Order::factory()->cancelled()->create()->status);

        $percentage = Coupon::factory()->percentage(20)->create();
        $this->assertSame('percentage', $percentage->type);
        $this->assertSame(20, $percentage->value);
        $this->assertSame('fixed', Coupon::factory()->fixed(50000)->create()->type);

        $variant = ProductVariant::factory()->create();
        $this->assertIsArray($variant->attributes);
        $this->assertGreaterThan(0, $variant->stock_quantity);

        $address = Address::factory()->create();
        $this->assertContains($address->province, Address::PROVINCES);

        $gateway = PaymentGateway::factory()->esewa()->create();
        $this->assertSame('esewa', $gateway->code);
        $this->assertFalse($gateway->is_enabled);
    }

    public function test_every_one_of_the_36_factories_creates_valid_rows(): void
    {
        $factories = [
            ActivityLog::factory(),
            Address::factory(),
            Banner::factory(),
            BlogCategory::factory(),
            BlogPost::factory(),
            Brand::factory(),
            Cart::factory(),
            CartItem::factory(),
            Category::factory(),
            ContactMessage::factory(),
            Coupon::factory(),
            CouponUsage::factory(),
            Faq::factory(),
            InventoryMovement::factory(),
            NewsletterSubscriber::factory(),
            NotificationPreference::factory(),
            Order::factory(),
            OrderItem::factory(),
            OrderStatusHistory::factory(),
            Page::factory(),
            PaymentEvent::factory(),
            PaymentGateway::factory(),
            PaymentTransaction::factory(),
            Product::factory(),
            ProductImage::factory(),
            ProductVariant::factory(),
            Refund::factory(),
            ReturnRequest::factory(),
            Review::factory(),
            Setting::factory(),
            Shipment::factory(),
            ShippingMethod::factory(),
            ShippingZone::factory(),
            StockReservation::factory(),
            User::factory(),
            Wishlist::factory(),
        ];

        $this->assertCount(36, $factories);

        foreach ($factories as $factory) {
            $model = $factory->create();
            $this->assertTrue($model->exists, get_class($model).' did not persist.');
            $this->assertGreaterThan(0, $model->getKey());
        }
    }

    public function test_store_setup_makes_a_clean_install_ready_without_demo_data(): void
    {
        $this->seed(StoreSetupSeeder::class);
        app(SettingsService::class)->set('store_name', 'My Store');
        $this->seed(StoreSetupSeeder::class);

        $this->assertSame('My Store', app(SettingsService::class)->get('store_name'));
        $this->assertSame(['cod'], PaymentGateway::where('is_enabled', true)->pluck('code')->all());
        $this->assertSame([0, 0, 0], [User::count(), Product::count(), Order::count()]);
        $this->assertSame(3, ShippingMethod::count());
        foreach (['/', '/about', '/terms-and-conditions', '/privacy-policy', '/shipping-policy', '/return-policy'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_demo_data_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new DatabaseSeeder)->run();
            $this->fail('Demo data was seeded in production.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('users', 0);
        }
    }
}
