<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\SafeHtml;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Records every store needs before it can sell: settings, payment gateways, delivery methods and
 * policy pages. It creates no accounts, products or orders, and never overwrites existing records,
 * so it is safe to run in production.
 */
class StoreSetupSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedSettings();
        $this->seedGateways();
        $this->seedShipping();
        $this->seedPages();
    }

    public function seedSettings(?User $superAdmin = null): void
    {
        $settings = app(SettingsService::class);

        $groups = [
            'general' => [
                'store_name' => ['Mero Bazaar', 'string'],
                'store_tagline' => ['Your Market, Your Choice', 'string'],
                'store_email' => ['support@merobazaar.com.np', 'string'],
                'store_phone' => ['+977-1-5970123', 'string'],
                'store_address' => ['New Road, Kathmandu, Nepal', 'string'],
                'currency' => ['NPR', 'string'],
                'store_maintenance_mode' => [false, 'boolean'],
                'facebook_url' => ['https://www.facebook.com/merobazaar', 'string'],
                'instagram_url' => ['https://www.instagram.com/merobazaar', 'string'],
                'tiktok_url' => ['https://www.tiktok.com/@merobazaar', 'string'],
            ],
            'commerce' => [
                'tax_enabled' => [false, 'boolean'],
                'tax_rate_bps' => [1300, 'integer'],
                'free_shipping_threshold' => [500000, 'integer'],
                'return_window_days' => [7, 'integer'],
                'reservation_ttl_minutes' => [30, 'integer'],
                'low_stock_threshold' => [5, 'integer'],
            ],
            'notifications' => [
                'alert_new_orders' => [true, 'boolean'],
                'alert_payments' => [true, 'boolean'],
                'alert_registrations' => [true, 'boolean'],
                'alert_low_stock' => [true, 'boolean'],
                'alert_reviews' => [true, 'boolean'],
            ],
        ];

        foreach ($groups as $group => $values) {
            foreach ($values as $key => [$value, $type]) {
                if (Setting::where('key', $key)->exists()) {
                    continue;
                }

                $settings->set($key, $value, $type, $group, true, $superAdmin?->id);
            }
        }

        $settings->forget();
    }

    /**
     * @return array<string, PaymentGateway>
     */
    public function seedGateways(?User $superAdmin = null): array
    {
        $definitions = [
            ['code' => 'esewa', 'name' => 'eSewa', 'description' => 'Pay instantly with eSewa wallet or connected banks.', 'is_enabled' => false, 'is_sandbox' => true, 'is_default' => false, 'display_order' => 1],
            ['code' => 'khalti', 'name' => 'Khalti', 'description' => 'Pay with Khalti wallet, mobile banking or cards.', 'is_enabled' => false, 'is_sandbox' => true, 'is_default' => false, 'display_order' => 2],
            ['code' => 'cod', 'name' => 'Cash on Delivery', 'description' => 'Pay in cash when your order arrives anywhere in Nepal.', 'is_enabled' => true, 'is_sandbox' => true, 'is_default' => true, 'display_order' => 3],
        ];

        $gateways = [];
        foreach ($definitions as $data) {
            $code = $data['code'];
            $gateway = PaymentGateway::where('code', $code)->first();

            if ($gateway === null) {
                $gateway = (new PaymentGateway)->forceFill([
                    ...$data,
                    'merchant_id' => null,
                    'public_key' => null,
                    'secret_key' => null,
                    'extra_config' => null,
                    'last_updated_by' => $superAdmin?->id,
                ]);
                $gateway->save();
            }

            $gateways[$code] = $gateway->fresh();
        }

        return $gateways;
    }

    /**
     * @return array{methods: array<string, ShippingMethod>, zones: array<int, ShippingZone>}
     */
    public function seedShipping(): array
    {
        $methodData = [
            ['Standard Delivery', 'standard', 'Reliable courier delivery across all 7 provinces of Nepal.', 10000, 2, 5, 1],
            ['Express Delivery', 'express', 'Priority delivery for urgent orders inside the valley and major cities.', 20000, 1, 2, 2],
            ['Store Pickup', 'pickup', 'Collect your order from our New Road, Kathmandu counter free of charge.', 0, 1, 2, 3],
        ];

        $methods = [];
        foreach ($methodData as [$name, $code, $description, $baseRate, $minDays, $maxDays, $sortOrder]) {
            $methods[$code] = ShippingMethod::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'slug' => $code,
                    'description' => $description,
                    'base_rate' => $baseRate,
                    'estimated_days_min' => $minDays,
                    'estimated_days_max' => $maxDays,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]
            );
        }

        $zoneData = [
            ['standard', 'All Nepal', null, null, 10000, 500000, 2, 5],
            ['standard', 'Bagmati Province', 'Bagmati', null, 8000, 500000, 2, 4],
            ['standard', 'Kathmandu District', 'Bagmati', 'Kathmandu', 6000, 500000, 1, 3],
            ['standard', 'Gandaki Province', 'Gandaki', null, 9000, 500000, 2, 4],
            ['standard', 'Koshi Province', 'Koshi', null, 11000, 500000, 3, 5],
            ['standard', 'Lumbini Province', 'Lumbini', null, 11000, 500000, 3, 5],
            ['standard', 'Madhesh Province', 'Madhesh', null, 11000, 500000, 3, 5],
            ['standard', 'Karnali Province', 'Karnali', null, 15000, 500000, 4, 7],
            ['standard', 'Sudurpashchim Province', 'Sudurpashchim', null, 15000, 500000, 4, 7],
            ['express', 'All Nepal', null, null, 20000, null, 1, 2],
            ['express', 'Bagmati Province', 'Bagmati', null, 15000, null, 1, 2],
            ['pickup', 'Store Pickup Counter', null, null, 0, null, 1, 1],
        ];

        $zones = [];
        foreach ($zoneData as [$methodCode, $name, $province, $district, $rate, $threshold, $minDays, $maxDays]) {
            $zones[] = ShippingZone::firstOrCreate(
                [
                    'shipping_method_id' => $methods[$methodCode]->id,
                    'name' => $name,
                ],
                [
                    'province' => $province,
                    'district' => $district,
                    'rate' => $rate,
                    'free_shipping_threshold' => $threshold,
                    'estimated_days_min' => $minDays,
                    'estimated_days_max' => $maxDays,
                    'is_active' => true,
                ]
            );
        }

        return ['methods' => $methods, 'zones' => collect($zones)];
    }

    public function seedPages(): void
    {
        $pageData = [
            ['About Us', 'about-us', '<p>Mero Bazaar (मेरो बजार) is a Nepali online marketplace built around a simple promise: Your Market, Your Choice. We bring genuine electronics, fashion, groceries, home essentials and more to customers across all seven provinces of Nepal.</p><h2>Our Commitment</h2><ul><li>Transparent pricing in Nepali Rupees (NPR)</li><li>Cash on Delivery, eSewa and Khalti payment options</li><li>7-day easy returns and official warranty support</li><li>Reliable courier delivery from Kathmandu to every district</li></ul>', 'Your Market, Your Choice — genuine products delivered across Nepal.'],
            ['Privacy Policy', 'privacy-policy', '<p>Mero Bazaar respects your privacy. This policy explains what information we collect when you create an account, place an order or subscribe to our newsletter, and how we use it.</p><h2>Information We Collect</h2><p>We collect your name, email address, Nepali mobile number, delivery address, order history and payment status needed to fulfill your order. Payment credentials are never stored by Mero Bazaar; eSewa and Khalti process wallet payments directly.</p><h2>How We Use It</h2><ul><li>Process and deliver orders across Nepal</li><li>Send mandatory order and payment notifications</li><li>Provide customer support and handle returns</li><li>Send marketing messages only when you opt in</li></ul><p>Contact us at support@merobazaar.com.np or +977-1-5970123 to request access or deletion of your data.</p>', 'How Mero Bazaar collects, uses and protects your personal information.'],
            ['Terms & Conditions', 'terms-and-conditions', '<p>By using Mero Bazaar you agree to these terms governing accounts, product listings, pricing in NPR, orders and returns in Nepal.</p><h2>Orders & Pricing</h2><p>All prices are displayed in Nepali Rupees (NPR) and exclusive of applicable taxes unless stated. An order is confirmed only after stock reservation and payment verification or Cash on Delivery confirmation.</p><h2>Customer Responsibilities</h2><ul><li>Provide an accurate Nepal delivery address and reachable phone number</li><li>Inspect parcels upon delivery and report damage promptly</li><li>Use coupon codes only as permitted by their terms</li></ul><p>Unpaid online orders whose 30-minute stock reservation expires may be cancelled automatically.</p>', 'Terms governing Mero Bazaar accounts, orders and pricing in Nepal.'],
            ['Shipping Policy', 'shipping-policy', '<p>Mero Bazaar delivers to all 7 provinces of Nepal through trusted courier partners including Pathao, Kirana and Aramex Nepal.</p><h2>Delivery Charges & Timing</h2><ul><li>Standard Delivery: from NPR 60 inside Kathmandu District, 2–5 business days nationwide</li><li>Express Delivery: from NPR 150, 1–2 business days in major cities</li><li>Store Pickup: free at New Road, Kathmandu</li><li>Free standard delivery on orders of NPR 5,000 or more</li></ul><p>Remote districts in Karnali and Sudurpashchim may take 4–7 business days. Our team will call before dispatch when your order notes request it.</p>', 'Nationwide Nepal delivery rates, estimated times and free shipping threshold.'],
            ['Return & Refund Policy', 'return-refund-policy', '<p>We offer a 7-day return window from the date of delivery for eligible items purchased on Mero Bazaar.</p><h2>Eligibility</h2><ul><li>Item must be unused, in original packaging with invoice and accessories</li><li>Report damaged or wrong items within 7 days of delivery</li><li>Electronics with official warranty must include the warranty card</li></ul><h2>Refunds</h2><p>Approved refunds are processed back to your original payment method (eSewa, Khalti) or via bank transfer for Cash on Delivery orders within 5–10 business days. Return pickup is arranged by our support team.</p>', '7-day returns and eSewa, Khalti or COD refund process in Nepal.'],
            ['Frequently Asked Questions', 'faq', '<p>Answers to the most common questions about ordering, Nepal delivery, eSewa and Khalti payments, warranty and 7-day returns at Mero Bazaar.</p><p>If you need more help, contact support@merobazaar.com.np or call +977-1-5970123 from 9 AM to 6 PM NST, Sunday to Friday.</p>', 'Quick answers about Mero Bazaar delivery, payments and returns.'],
        ];

        foreach ($pageData as [$title, $slug, $content, $excerpt]) {
            Page::firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'content' => SafeHtml::clean($content),
                    'excerpt' => $excerpt,
                    'template' => 'default',
                    'is_published' => true,
                    'meta_title' => $title.' | Mero Bazaar',
                    'meta_description' => $excerpt,
                ]
            );
        }
    }
}
