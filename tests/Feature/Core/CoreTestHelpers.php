<?php

namespace Tests\Feature\Core;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentGateway;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Explicit model builders for core domain tests (no factories required).
 */
trait CoreTestHelpers
{
    private int $helperSequence = 0;

    protected function setUpCore(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->loadBomFreeNotificationClasses();
    }

    /**
     * The Notification subclasses in app/Notifications carry a UTF-8 BOM which
     * PHP 8.6 rejects when autoloading (namespace must be the first statement).
     * Load BOM-stripped copies in the test process without editing app files.
     */
    private function loadBomFreeNotificationClasses(): void
    {
        foreach (glob(app_path('Notifications/*.php')) ?: [] as $file) {
            $class = 'App\\Notifications\\'.basename($file, '.php');
            if (class_exists($class, false)) {
                continue;
            }

            $source = file_get_contents($file);
            if ($source !== false && str_starts_with($source, "\xEF\xBB\xBF")) {
                eval(preg_replace('/^\xEF\xBB\xBF<\?php\s*/', '', $source) ?? '');
            }
        }
    }

    protected function makeUser(string $role = 'customer', ?string $email = null): User
    {
        $this->helperSequence++;

        $user = User::create([
            'name' => 'Test User '.$this->helperSequence,
            'email' => $email ?: 'user'.$this->helperSequence.'@example.test',
            'password' => 'password123',
            'phone' => '9851012345',
        ]);
        $user->forceFill([
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        return $user->fresh();
    }

    protected function makeCategory(): Category
    {
        $this->helperSequence++;

        return Category::create([
            'name' => 'Category '.$this->helperSequence,
            'slug' => 'category-'.$this->helperSequence,
            'is_active' => true,
        ]);
    }

    protected function makeProduct(Category|array|null $category = null, array $overrides = []): Product
    {
        if (is_array($category)) {
            $overrides = $category;
            $category = null;
        }
        $this->helperSequence++;
        $category ??= $this->makeCategory();

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Product '.$this->helperSequence,
            'slug' => 'product-'.$this->helperSequence,
            'sku' => 'SKU-'.$this->helperSequence,
            'base_price' => 100000,
            'stock_quantity' => 10,
            'low_stock_threshold' => 5,
            'status' => 'published',
            'is_active' => true,
            'has_variants' => false,
            'sold_count' => 0,
        ], $overrides));
    }

    protected function makeVariant(Product $product, array $overrides = []): ProductVariant
    {
        $this->helperSequence++;

        return ProductVariant::create(array_merge([
            'product_id' => $product->id,
            'name' => 'Variant '.$this->helperSequence,
            'sku' => 'VAR-'.$this->helperSequence,
            'price' => (int) $product->base_price,
            'stock_quantity' => 10,
            'low_stock_threshold' => 5,
            'is_active' => true,
            'attributes' => ['size' => 'M'],
        ], $overrides));
    }

    protected function makeGateway(string $code, array $overrides = []): PaymentGateway
    {
        $defaults = match ($code) {
            'esewa' => [
                'name' => 'eSewa',
                'is_enabled' => true,
                'is_sandbox' => true,
                'is_default' => false,
                'merchant_id' => 'EPAYTEST',
            ],
            'khalti' => [
                'name' => 'Khalti',
                'is_enabled' => true,
                'is_sandbox' => true,
                'is_default' => false,
            ],
            'cod' => [
                'name' => 'Cash on Delivery',
                'is_enabled' => true,
                'is_sandbox' => true,
                'is_default' => true,
            ],
            default => ['name' => ucfirst($code), 'is_enabled' => true],
        };

        $gateway = new PaymentGateway;
        $gateway->forceFill(array_merge([
            'code' => $code,
            'name' => 'Gateway',
            'is_enabled' => false,
            'is_sandbox' => true,
            'is_default' => false,
        ], $defaults, $overrides))->save();

        // secret_key uses an encrypted cast; set via accessor so it is encrypted at rest.
        if (array_key_exists('secret_key', $overrides)) {
            $gateway->secret_key = $overrides['secret_key'];
            $gateway->save();
        }

        return $gateway->fresh();
    }

    protected function makeShippingMethod(array $overrides = []): ShippingMethod
    {
        $this->helperSequence++;

        return ShippingMethod::create(array_merge([
            'name' => 'Standard Delivery '.$this->helperSequence,
            'code' => 'standard-'.$this->helperSequence,
            'slug' => 'standard-'.$this->helperSequence,
            'base_rate' => 10000,
            'estimated_days_min' => 2,
            'estimated_days_max' => 4,
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    protected function makeShippingZone(ShippingMethod $method, array $overrides = []): ShippingZone
    {
        return ShippingZone::create(array_merge([
            'shipping_method_id' => $method->id,
            'name' => 'Nationwide',
            'province' => null,
            'district' => null,
            'rate' => 10000,
            'is_active' => true,
        ], $overrides));
    }

    protected function makeAddress(User $user, array $overrides = []): Address
    {
        return Address::create(array_merge([
            'user_id' => $user->id,
            'label' => 'Home',
            'full_name' => $user->name,
            'phone' => '9851012345',
            'province' => 'Bagmati',
            'district' => 'Kathmandu',
            'municipality' => 'Kathmandu',
            'ward_number' => '12',
            'street' => 'Thamel Road',
            'is_default' => true,
        ], $overrides));
    }

    protected function makeOrder(User $user, PaymentGateway $gateway, array $overrides = []): Order
    {
        $this->helperSequence++;
        $address = $this->makeAddress($user)->toSnapshot();

        return Order::create(array_merge([
            'order_number' => 'MBTEST'.$this->helperSequence.strtoupper(Str::random(4)),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '9851012345',
            'shipping_address' => $address,
            'billing_address' => $address,
            'subtotal' => 150000,
            'discount_amount' => 0,
            'shipping_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 150000,
            'currency' => 'NPR',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => $gateway->code,
            'payment_gateway_id' => $gateway->id,
            'stock_reserved' => false,
        ], $overrides));
    }

    protected function makeOrderItem(Order $order, Product $product, int $quantity = 1, ?ProductVariant $variant = null): OrderItem
    {
        return OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'product_name' => $product->name,
            'variant_name' => $variant?->name,
            'sku' => $variant?->sku ?: $product->sku,
            'unit_price' => $variant ? (int) $variant->price : (int) $product->base_price,
            'quantity' => $quantity,
            'total_price' => ($variant ? (int) $variant->price : (int) $product->base_price) * $quantity,
        ]);
    }

    protected function makeTransaction(Order $order, PaymentGateway $gateway, array $overrides = []): PaymentTransaction
    {
        $this->helperSequence++;
        $uuid = 'MB-261228-'.strtoupper(bin2hex(random_bytes(4))).'-'.$this->helperSequence;

        return PaymentTransaction::create(array_merge([
            'order_id' => $order->id,
            'payment_gateway_id' => $gateway->id,
            'user_id' => $order->user_id,
            'amount' => (int) $order->total_amount,
            'currency' => 'NPR',
            'status' => 'pending',
            'transaction_uuid' => $uuid,
        ], $overrides));
    }
}
