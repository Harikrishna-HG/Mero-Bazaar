<?php

namespace Database\Seeders;

/*
 * Mero Bazaar (मेरो बजार) demo seed data.
 *
 * Demo login credentials (password for every account: 'password'):
 *   Super Admin : superadmin@merobazaar.com.np  (Hari Prasad Sharma)
 *   Admin       : admin@merobazaar.com.np       (Rajesh Shrestha)
 *   Admin       : ops@merobazaar.com.np         (Priya Gurung)
 *   Customers   : aarav.karki@example.com.np, sita.tamang@example.com.np,
 *                 bibek.gurung@example.com.np, anita.shrestha@example.com.np,
 *                 rohan.thapa@example.com.np, prakriti.rai@example.com.np,
 *                 suman.paudel@example.com.np, kritika.adhikari@example.com.np,
 *                 nikhil.bhattarai@example.com.np, pooja.chhetri@example.com.np
 *
 * Payment gateways eSewa and Khalti are seeded disabled/unconfigured (sandbox,
 * null merchant_id and secret_key) so an administrator configures live credentials
 * explicitly. Cash on Delivery is enabled and default. All images are generated
 * locally on the public storage disk with GD; no external image URLs are used.
 */

use App\Models\ActivityLog;
use App\Models\Address;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Brand;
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
use App\Models\PaymentEvent;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\Shipment;
use App\Models\StockReservation;
use App\Models\User;
use App\Services\ImageUploader;
use App\Services\SettingsService;
use App\Services\ShippingService;
use App\Support\SafeHtml;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // The demo accounts, including the super admin, have a public password.
        if (app()->isProduction()) {
            throw new \RuntimeException('Demo data cannot be seeded in production. Use StoreSetupSeeder instead.');
        }

        $superAdmin = $this->seedUsers();
        $setup = new StoreSetupSeeder;
        $setup->seedSettings($superAdmin);
        $catalog = $this->seedCatalog();
        $gateways = $setup->seedGateways($superAdmin);
        $shipping = $setup->seedShipping();
        $coupons = $this->seedCoupons();
        $verifiedItems = $this->seedOrders($catalog, $gateways, $shipping, $coupons, $superAdmin);
        $this->seedReviews($verifiedItems, $superAdmin);
        $setup->seedPages();
        $this->seedContent();
        $this->seedNotificationsAndActivity($superAdmin);

        app(SettingsService::class)->forget();
    }

    private function seedUsers(): User
    {
        $superAdmin = $this->firstOrCreateUser(
            'super_admin',
            ['email' => 'superadmin@merobazaar.com.np'],
            ['name' => 'Hari Prasad Sharma', 'phone' => '9801000001']
        );

        $admins = [
            ['email' => 'admin@merobazaar.com.np', 'name' => 'Rajesh Shrestha', 'phone' => '9801000002'],
            ['email' => 'ops@merobazaar.com.np', 'name' => 'Priya Gurung', 'phone' => '9801000003'],
        ];

        foreach ($admins as $data) {
            $this->firstOrCreateUser('admin', ['email' => $data['email']], $data);
        }

        $customers = [
            ['name' => 'Aarav Karki', 'email' => 'aarav.karki@example.com.np', 'phone' => '9841000001', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'municipality' => 'Kathmandu Metropolitan City', 'ward_number' => '23', 'street' => 'New Road', 'landmark' => 'Near Tripureshwor'],
            ['name' => 'Sita Tamang', 'email' => 'sita.tamang@example.com.np', 'phone' => '9841000002', 'province' => 'Bagmati', 'district' => 'Lalitpur', 'municipality' => 'Lalitpur Metropolitan City', 'ward_number' => '5', 'street' => 'Pulchowk', 'landmark' => 'Opposite Patan Hospital'],
            ['name' => 'Bibek Gurung', 'email' => 'bibek.gurung@example.com.np', 'phone' => '9841000003', 'province' => 'Gandaki', 'district' => 'Kaski', 'municipality' => 'Pokhara Metropolitan City', 'ward_number' => '6', 'street' => 'Lakeside', 'landmark' => 'Near Phewa Lake'],
            ['name' => 'Anita Shrestha', 'email' => 'anita.shrestha@example.com.np', 'phone' => '9841000004', 'province' => 'Bagmati', 'district' => 'Bhaktapur', 'municipality' => 'Bhaktapur Municipality', 'ward_number' => '4', 'street' => 'Taumadhi', 'landmark' => 'Near Nyatapola Temple'],
            ['name' => 'Rohan Thapa', 'email' => 'rohan.thapa@example.com.np', 'phone' => '9841000005', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'municipality' => 'Kathmandu Metropolitan City', 'ward_number' => '31', 'street' => 'Durbar Marg', 'landmark' => 'Beside Cinema Hall'],
            ['name' => 'Prakriti Rai', 'email' => 'prakriti.rai@example.com.np', 'phone' => '9841000006', 'province' => 'Koshi', 'district' => 'Morang', 'municipality' => 'Biratnagar Metropolitan City', 'ward_number' => '12', 'street' => 'Main Road', 'landmark' => 'Near Market Chowk'],
            ['name' => 'Suman Paudel', 'email' => 'suman.paudel@example.com.np', 'phone' => '9841000007', 'province' => 'Lumbini', 'district' => 'Rupandehi', 'municipality' => 'Bhairahawa Metropolitan City', 'ward_number' => '9', 'street' => 'City Hall Road', 'landmark' => 'Opposite Bus Park'],
            ['name' => 'Kritika Adhikari', 'email' => 'kritika.adhikari@example.com.np', 'phone' => '9841000008', 'province' => 'Sudurpashchim', 'district' => 'Kailali', 'municipality' => 'Dhangadhi Sub-Metropolitan City', 'ward_number' => '7', 'street' => 'Tribhuvan Chowk', 'landmark' => 'Near Zonal Hospital'],
            ['name' => 'Nikhil Bhattarai', 'email' => 'nikhil.bhattarai@example.com.np', 'phone' => '9841000009', 'province' => 'Madhesh', 'district' => 'Dhanusha', 'municipality' => 'Janakpur Sub-Metropolitan City', 'ward_number' => '14', 'street' => 'Ram Mandir Road', 'landmark' => 'Near Janaki Mandir'],
            ['name' => 'Pooja Chhetri', 'email' => 'pooja.chhetri@example.com.np', 'phone' => '9841000010', 'province' => 'Karnali', 'district' => 'Surkhet', 'municipality' => 'Birendranagar Municipality', 'ward_number' => '3', 'street' => 'Birendranagar Road', 'landmark' => 'Near Karnali Park'],
        ];

        foreach ($customers as $data) {
            $user = $this->firstOrCreateUser('customer', ['email' => $data['email']], [
                'name' => $data['name'],
                'phone' => $data['phone'],
            ]);

            $address = Address::firstOrCreate(
                ['user_id' => $user->id, 'label' => 'Home'],
                [
                    'full_name' => $user->name,
                    'phone' => $user->phone,
                    'province' => $data['province'],
                    'district' => $data['district'],
                    'municipality' => $data['municipality'],
                    'ward_number' => $data['ward_number'],
                    'street' => $data['street'],
                    'landmark' => $data['landmark'],
                    'postal_code' => '44600',
                    'is_default' => true,
                ]
            );

            $address->postal_code = match ($data['province']) {
                'Bagmati' => '44600',
                'Gandaki' => '33700',
                'Koshi' => '56000',
                'Lumbini' => '32900',
                'Madhesh' => '45600',
                'Karnali' => '21700',
                'Sudurpashchim' => '10900',
                default => '44600',
            };
            $address->save();
        }

        // Give every seeded user notification preferences so all toggles work immediately.
        foreach (User::all() as $user) {
            $user->preference();
        }

        return $superAdmin->fresh();
    }

    /**
     * @param  array<string, mixed>  $lookup
     * @param  array<string, mixed>  $attributes
     */
    private function firstOrCreateUser(string $role, array $lookup, array $attributes): User
    {
        $user = User::where($lookup)->first();

        if ($user === null) {
            $user = (new User)->forceFill([
                ...$lookup,
                ...$attributes,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => $role,
                'is_active' => true,
            ]);
            $user->save();
        }

        return $user->fresh();
    }

    /**
     * @return array{categories: array<string, Category>, brands: array<string, Brand>, products: array<string, Product>, variants: array<int, ProductVariant>}
     */
    private function seedCatalog(): array
    {
        $this->generateImage('brands/mero-bazaar.jpg', 'MERO BAZAAR', 'Mero Bazaar', 400, 400, '#eef4ff', '#1e3a8a');

        $categoryData = [
            ['Mobiles & Accessories', 'mobiles-accessories', 'Smartphones, feature phones and mobile essentials for every budget in Nepal.', '#e0f2fe', '#0369a1'],
            ['Laptops & Computers', 'laptops-computers', 'Laptops, notebooks and computing gear for students, creators and offices.', '#ede9fe', '#6d28d9'],
            ['Home Appliances', 'home-appliances', 'Inverter ACs, refrigerators, washing machines and televisions with Nepal warranty.', '#dcfce7', '#15803d'],
            ['Fashion & Clothing', 'fashion-clothing', 'Everyday sportswear, footwear and apparel from trusted brands.', '#ffe4e6', '#be123c'],
            ['Groceries & Essentials', 'groceries-essentials', 'Organic tea, Himalayan honey, rice, coffee and pantry staples from Nepal.', '#fef3c7', '#b45309'],
            ['Beauty & Personal Care', 'beauty-personal-care', 'Natural skincare, ayurvedic hair care and daily grooming essentials.', '#fce7f3', '#be185d'],
            ['Home & Kitchen', 'home-kitchen', 'Cookware, microwaves, storage and practical kitchen upgrades.', '#e0e7ff', '#4338ca'],
            ['Books & Stationery', 'books-stationery', 'Nepali and English books, study guides and notebooks for every learner.', '#f1f5f9', '#334155'],
            ['Sports & Outdoors', 'sports-outdoors', 'Fitness gear and trekking equipment built for the Himalayas.', '#ccfbf1', '#0f766e'],
            ['Electronics Accessories', 'electronics-accessories', 'Headphones, chargers, cables and power banks for your devices.', '#f3e8ff', '#7e22ce'],
        ];

        $categories = [];
        foreach ($categoryData as $index => [$name, $slug, $description, $bg, $accent]) {
            $image = 'categories/'.$slug.'.jpg';
            $this->generateImage($image, $name, 'Mero Bazaar', 600, 600, $bg, $accent);

            $categories[$slug] = Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'image' => $image,
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => $index + 1,
                    'meta_title' => $name.' | Mero Bazaar',
                    'meta_description' => $description,
                ]
            );
        }

        $brandData = [
            ['Samsung', 'samsung', 'Samsung Nepal authorized electronics and home appliances.', 'https://www.samsung.com/np/'],
            ['Apple', 'apple', 'Genuine Apple devices with official warranty support.', 'https://www.apple.com/'],
            ['Xiaomi', 'xiaomi', 'Value-packed smartphones and smart accessories.', 'https://www.mi.com/np/'],
            ['HP', 'hp', 'Reliable laptops and printers for work and study.', 'https://www.hp.com/np-en/'],
            ['Dell', 'dell', 'Performance notebooks and business computing.', 'https://www.dell.com/'],
            ['Sony', 'sony', 'Audio, televisions and consumer entertainment.', 'https://www.sony.com/'],
            ['LG', 'lg', 'Innovative home appliances and kitchen electronics.', 'https://www.lg.com/np/'],
            ['Adidas', 'adidas', 'Sportswear, footwear and active lifestyle gear.', 'https://www.adidas.com/'],
        ];

        $brands = [];
        foreach ($brandData as $index => [$name, $slug, $description, $website]) {
            $logo = 'brands/'.$slug.'.jpg';
            $this->generateImage($logo, $name, 'Mero Bazaar', 400, 400, '#eef4ff', '#1e3a8a');

            $brands[$slug] = Brand::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'logo' => $logo,
                    'website' => $website,
                    'is_active' => true,
                    'is_featured' => $index < 5,
                    'sort_order' => $index + 1,
                    'meta_title' => $name.' Products | Mero Bazaar',
                    'meta_description' => $description,
                ]
            );
        }

        $productRows = $this->catalogProducts();
        $products = [];
        $variants = [];

        foreach ($productRows as $index => $row) {
            $slug = Str::slug($row['name']);
            $category = $categories[$row['category']];
            $brand = $row['brand'] !== null ? $brands[$row['brand']] : null;
            $hasVariants = isset($row['variants']);

            $product = Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $category->id,
                    'brand_id' => $brand?->id,
                    'name' => $row['name'],
                    'sku' => 'MB-'.strtoupper(substr($row['category'], 0, 3)).'-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'short_description' => $row['short'],
                    'description' => '<p>'.$row['description'].'</p><p>Order from Mero Bazaar with nationwide Nepal delivery, Cash on Delivery and a 7-day easy return window.</p>',
                    'base_price' => $row['price'],
                    'compare_price' => $row['compare'] ?? null,
                    'has_variants' => $hasVariants,
                    'stock_quantity' => $hasVariants ? 0 : ($row['stock'] ?? 20),
                    'low_stock_threshold' => 5,
                    'weight_grams' => $row['weight'] ?? 500,
                    'dimensions' => ['length_cm' => 25, 'width_cm' => 18, 'height_cm' => 12],
                    'specifications' => $row['specs'],
                    'attributes' => $hasVariants ? ['options' => array_keys($row['variants'][0]['attributes'])] : null,
                    'status' => 'published',
                    'is_active' => true,
                    'is_featured' => $row['featured'] ?? false,
                    'is_new' => $row['new'] ?? false,
                    'is_best_seller' => $row['best_seller'] ?? false,
                    'sold_count' => 0,
                    'rating_avg' => 0,
                    'rating_count' => 0,
                    'meta_title' => $row['name'].' | Mero Bazaar',
                    'meta_description' => $row['short'],
                ]
            );

            for ($imageNumber = 1; $imageNumber <= 2; $imageNumber++) {
                $relativePath = 'products/'.$slug.'-'.$imageNumber.'.jpg';
                $this->generateImage(
                    $relativePath,
                    $row['name'].' #'.$imageNumber,
                    'Mero Bazaar',
                    800,
                    800,
                    $imageNumber === 1 ? '#eef4ff' : '#ecfdf5',
                    $imageNumber === 1 ? '#1e3a8a' : '#047857'
                );

                ProductImage::firstOrCreate(
                    ['product_id' => $product->id, 'path' => $relativePath],
                    [
                        'alt_text' => $row['name'].' view '.$imageNumber,
                        'sort_order' => $imageNumber,
                        'is_primary' => $imageNumber === 1,
                    ]
                );
            }

            if ($hasVariants) {
                $variantIndex = 0;
                foreach ($row['variants'] as $variantData) {
                    $variantIndex++;
                    $variantSku = 'MB-VAR-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT).'-'.$variantIndex;
                    $variant = ProductVariant::firstOrCreate(
                        ['sku' => $variantSku],
                        [
                            'product_id' => $product->id,
                            'name' => $variantData['name'],
                            'price' => $variantData['price'],
                            'compare_price' => $variantData['compare'] ?? null,
                            'stock_quantity' => $variantData['stock'],
                            'low_stock_threshold' => 5,
                            'attributes' => $variantData['attributes'],
                            'image' => null,
                            'weight_grams' => $row['weight'] ?? 500,
                            'is_active' => true,
                        ]
                    );
                    $variants[] = $variant;
                }

                $product->syncAggregateStock();
            }

            $products[$slug] = $product->fresh();
        }

        return ['categories' => $categories, 'brands' => $brands, 'products' => $products, 'variants' => $variants];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function catalogProducts(): array
    {
        return [
            ['name' => 'Samsung Galaxy A55 5G', 'category' => 'mobiles-accessories', 'brand' => 'samsung', 'short' => '5G smartphone with 50MP camera, Super AMOLED display and 5000mAh battery.', 'description' => 'Built for everyday performance in Nepal with a bright 120Hz Super AMOLED screen, flagship-grade metal frame and long-lasting 5000mAh battery with 25W fast charging.', 'price' => 5490000, 'compare' => 5990000, 'featured' => true, 'best_seller' => true, 'weight' => 213, 'specs' => ['Display' => '6.6-inch Super AMOLED 120Hz', 'Camera' => '50MP OIS + 12MP + 5MP', 'Battery' => '5000 mAh, 25W', 'Warranty' => '1 Year Official Samsung Nepal'], 'variants' => [
                ['name' => '128GB / Awesome Navy', 'attributes' => ['Storage' => '128GB', 'Color' => 'Awesome Navy'], 'price' => 5490000, 'compare' => 5990000, 'stock' => 14],
                ['name' => '256GB / Awesome Iceblue', 'attributes' => ['Storage' => '256GB', 'Color' => 'Awesome Iceblue'], 'price' => 6290000, 'compare' => 6790000, 'stock' => 10],
                ['name' => '256GB / Awesome Lilac', 'attributes' => ['Storage' => '256GB', 'Color' => 'Awesome Lilac'], 'price' => 6290000, 'compare' => 6790000, 'stock' => 8],
            ]],
            ['name' => 'Apple iPhone 15', 'category' => 'mobiles-accessories', 'brand' => 'apple', 'short' => 'A16 Bionic, Dynamic Island and 48MP main camera with USB-C.', 'description' => 'A refined iPhone with Dynamic Island, a 48MP main camera for sharp low-light photos, USB-C connectivity and all-day battery life.', 'price' => 11900000, 'compare' => 12900000, 'featured' => true, 'weight' => 171, 'specs' => ['Chip' => 'A16 Bionic', 'Camera' => '48MP Main + 12MP Ultra Wide', 'Connector' => 'USB-C', 'Warranty' => '1 Year Authorized Nepal Warranty'], 'variants' => [
                ['name' => '128GB / Black', 'attributes' => ['Storage' => '128GB', 'Color' => 'Black'], 'price' => 11900000, 'compare' => 12900000, 'stock' => 8],
                ['name' => '128GB / Blue', 'attributes' => ['Storage' => '128GB', 'Color' => 'Blue'], 'price' => 11900000, 'compare' => 12900000, 'stock' => 7],
                ['name' => '256GB / Pink', 'attributes' => ['Storage' => '256GB', 'Color' => 'Pink'], 'price' => 13700000, 'compare' => 14900000, 'stock' => 5],
            ]],
            ['name' => 'Xiaomi Redmi Note 13 Pro', 'category' => 'mobiles-accessories', 'brand' => 'xiaomi', 'short' => '200MP camera, 120Hz AMOLED and 67W turbo charging.', 'description' => 'A crowd favorite in Nepal offering a stunning 200MP camera, crisp 120Hz AMOLED display and rapid 67W charging in a slim design.', 'price' => 3990000, 'compare' => 4490000, 'best_seller' => true, 'weight' => 187, 'specs' => ['Display' => '6.67-inch 120Hz AMOLED', 'Camera' => '200MP OIS', 'Battery' => '5100 mAh, 67W', 'Warranty' => '1 Year Xiaomi Nepal'], 'variants' => [
                ['name' => '128GB / Midnight Black', 'attributes' => ['Storage' => '128GB', 'Color' => 'Midnight Black'], 'price' => 3990000, 'compare' => 4490000, 'stock' => 20],
                ['name' => '256GB / Aurora Purple', 'attributes' => ['Storage' => '256GB', 'Color' => 'Aurora Purple'], 'price' => 4490000, 'compare' => 4990000, 'stock' => 16],
            ]],
            ['name' => 'Samsung Galaxy M15 5G', 'category' => 'mobiles-accessories', 'brand' => 'samsung', 'short' => 'Affordable 5G with 6000mAh battery and 90Hz Super AMOLED.', 'description' => 'Big battery life and reliable 5G connectivity for students and travelers across Nepal.', 'price' => 2490000, 'compare' => 2790000, 'new' => true, 'stock' => 30, 'weight' => 215, 'specs' => ['Display' => '6.5-inch 90Hz Super AMOLED', 'Battery' => '6000 mAh', 'Network' => '5G', 'Warranty' => '1 Year Official Samsung Nepal']],

            ['name' => 'HP Pavilion 15 Laptop', 'category' => 'laptops-computers', 'brand' => 'hp', 'short' => '15.6-inch Full HD laptop for study, work and everyday multitasking.', 'description' => 'A dependable Pavilion with fast SSD storage, crisp anti-glare display and thermal tuning for long-study sessions.', 'price' => 11800000, 'compare' => 12900000, 'featured' => true, 'weight' => 1750, 'specs' => ['Processor' => 'Intel Core i5 13th Gen', 'Memory' => '16GB DDR4', 'Storage' => '512GB NVMe SSD', 'Warranty' => '1 Year HP Nepal'], 'variants' => [
                ['name' => 'i5 / 16GB / 512GB SSD', 'attributes' => ['Processor' => 'Core i5', 'RAM' => '16GB', 'Storage' => '512GB'], 'price' => 11800000, 'compare' => 12900000, 'stock' => 6],
                ['name' => 'i7 / 16GB / 1TB SSD', 'attributes' => ['Processor' => 'Core i7', 'RAM' => '16GB', 'Storage' => '1TB'], 'price' => 14200000, 'compare' => 15500000, 'stock' => 4],
            ]],
            ['name' => 'Dell Inspiron 14 Laptop', 'category' => 'laptops-computers', 'brand' => 'dell', 'short' => 'Compact 14-inch laptop with Intel Core i5 and 16GB RAM.', 'description' => 'Portable, quiet and productive — ideal for college campuses, cafés and home offices in Kathmandu.', 'price' => 10500000, 'compare' => 11500000, 'stock' => 9, 'weight' => 1560, 'specs' => ['Processor' => 'Intel Core i5', 'Memory' => '16GB', 'Storage' => '512GB SSD', 'Warranty' => '1 Year Dell Nepal']],
            ['name' => 'Apple MacBook Air M2', 'category' => 'laptops-computers', 'brand' => 'apple', 'short' => 'Fanless M2 power, 13.6-inch Liquid Retina and up to 18 hours battery.', 'description' => 'Ultra-thin aluminum body with silent performance that sails through coding, design and everyday work.', 'price' => 14500000, 'compare' => 15900000, 'featured' => true, 'weight' => 1240, 'specs' => ['Chip' => 'Apple M2', 'Display' => '13.6-inch Liquid Retina', 'Battery' => 'Up to 18 hours', 'Warranty' => '1 Year Authorized Nepal Warranty'], 'variants' => [
                ['name' => '13-inch / 256GB / Midnight', 'attributes' => ['Storage' => '256GB', 'Color' => 'Midnight'], 'price' => 14500000, 'compare' => 15900000, 'stock' => 5],
                ['name' => '13-inch / 512GB / Starlight', 'attributes' => ['Storage' => '512GB', 'Color' => 'Starlight'], 'price' => 16500000, 'compare' => 17900000, 'stock' => 3],
            ]],
            ['name' => 'HP Chromebook 14', 'category' => 'laptops-computers', 'brand' => 'hp', 'short' => 'Lightweight ChromeOS laptop with fast boot and long battery life.', 'description' => 'Simple, secure and great value for online classes and web-based work.', 'price' => 4800000, 'compare' => 5200000, 'new' => true, 'stock' => 18, 'weight' => 1470, 'specs' => ['OS' => 'ChromeOS', 'Memory' => '8GB', 'Storage' => '256GB eMMC', 'Warranty' => '1 Year HP Nepal']],

            ['name' => 'LG 1.5 Ton Inverter AC', 'category' => 'home-appliances', 'brand' => 'lg', 'short' => 'Dual inverter compressor with energy-saving cooling for Nepali summers.', 'description' => 'Quiet, efficient cooling with 5-star inverter technology, anti-bacterial filter and fast cooling mode.', 'price' => 7850000, 'compare' => 8500000, 'best_seller' => true, 'stock' => 12, 'weight' => 32000, 'specs' => ['Capacity' => '1.5 Ton', 'Compressor' => 'Dual Inverter', 'Refrigerant' => 'R32', 'Warranty' => '1 Year Product, 10 Year Compressor']],
            ['name' => 'Samsung 253L Double Door Refrigerator', 'category' => 'home-appliances', 'brand' => 'samsung', 'short' => 'Digital inverter refrigerator with convertible freezer modes.', 'description' => 'Spacious 253-litre refrigerator designed for reliable cooling even during frequent power cuts.', 'price' => 6250000, 'compare' => 6890000, 'stock' => 10, 'weight' => 54000, 'specs' => ['Capacity' => '253 Litres', 'Type' => 'Double Door', 'Compressor' => 'Digital Inverter', 'Warranty' => '1 Year Product, 10 Year Compressor']],
            ['name' => 'LG 7kg Front Load Washing Machine', 'category' => 'home-appliances', 'brand' => 'lg', 'short' => 'AI Direct Drive front loader with steam care and 6 Motion washing.', 'description' => 'Gentle on fabrics with smart load sensing, turbo wash and low-noise direct drive motor.', 'price' => 4950000, 'compare' => 5500000, 'stock' => 11, 'weight' => 62000, 'specs' => ['Capacity' => '7 kg', 'Motor' => 'Inverter Direct Drive', 'Spin Speed' => '1200 RPM', 'Warranty' => '1 Year LG Nepal']],
            ['name' => 'Sony 43-inch 4K Smart TV', 'category' => 'home-appliances', 'brand' => 'sony', 'short' => '4K HDR Google TV with X1 processor and clear phase audio.', 'description' => 'Vivid 4K HDR picture with Google TV apps and vibrant sound for family movie nights.', 'price' => 8900000, 'compare' => 9900000, 'featured' => true, 'weight' => 9800, 'specs' => ['Resolution' => '4K UHD', 'OS' => 'Google TV', 'HDR' => 'HDR10 / HLG', 'Warranty' => '1 Year Sony Nepal'], 'variants' => [
                ['name' => '43-inch 4K', 'attributes' => ['Screen Size' => '43 inch'], 'price' => 8900000, 'compare' => 9900000, 'stock' => 7],
                ['name' => '50-inch 4K', 'attributes' => ['Screen Size' => '50 inch'], 'price' => 11900000, 'compare' => 13200000, 'stock' => 5],
            ]],

            ['name' => 'Adidas Ultraboost Light Running Shoes', 'category' => 'fashion-clothing', 'brand' => 'adidas', 'short' => 'Light responsive BOOST cushioning with a breathable knit upper.', 'description' => 'Lightweight daily trainer built for comfort on Kathmandu streets, park runs and long travel days.', 'price' => 1950000, 'compare' => 2300000, 'best_seller' => true, 'weight' => 680, 'specs' => ['Upper' => 'Primeknit+', 'Midsole' => 'BOOST Light', 'Outsole' => 'Continental Rubber', 'Warranty' => 'Authentic Adidas Product'], 'variants' => [
                ['name' => 'UK 8 / Core Black', 'attributes' => ['Size' => 'UK 8', 'Color' => 'Core Black'], 'price' => 1950000, 'compare' => 2300000, 'stock' => 12],
                ['name' => 'UK 9 / Cloud White', 'attributes' => ['Size' => 'UK 9', 'Color' => 'Cloud White'], 'price' => 1950000, 'compare' => 2300000, 'stock' => 10],
                ['name' => 'UK 10 / Navy', 'attributes' => ['Size' => 'UK 10', 'Color' => 'Navy'], 'price' => 1950000, 'compare' => 2300000, 'stock' => 8],
            ]],
            ['name' => 'Adidas Essential Fleece Hoodie', 'category' => 'fashion-clothing', 'brand' => 'adidas', 'short' => 'Soft brushed fleece hoodie for cool Himalayan evenings.', 'description' => 'Relaxed-fit hoodie with kangaroo pocket and ribbed cuffs for everyday comfort.', 'price' => 450000, 'compare' => 550000, 'weight' => 520, 'specs' => ['Fabric' => '70% Cotton, 30% Recycled Polyester', 'Fit' => 'Regular', 'Care' => 'Machine Wash Cold'], 'variants' => [
                ['name' => 'M / Black', 'attributes' => ['Size' => 'M', 'Color' => 'Black'], 'price' => 450000, 'compare' => 550000, 'stock' => 18],
                ['name' => 'L / Medium Grey', 'attributes' => ['Size' => 'L', 'Color' => 'Medium Grey'], 'price' => 450000, 'compare' => 550000, 'stock' => 15],
            ]],
            ['name' => 'Adidas Classic Daily Backpack', 'category' => 'fashion-clothing', 'brand' => 'adidas', 'short' => 'Water-resistant 20L backpack with padded laptop sleeve.', 'description' => 'Roomy commuter backpack with multiple pockets and comfortable padded straps.', 'price' => 320000, 'compare' => 380000, 'stock' => 35, 'weight' => 480, 'specs' => ['Volume' => '20 Litres', 'Laptop Sleeve' => 'Up to 15 inch', 'Material' => 'Recycled Polyester']],
            ['name' => 'Adidas Training Track Pants', 'category' => 'fashion-clothing', 'brand' => 'adidas', 'short' => 'Stretchy tapered track pants with zip pockets.', 'description' => 'Lightweight training pants that move with you from gym to weekend errands.', 'price' => 380000, 'compare' => 450000, 'new' => true, 'stock' => 25, 'weight' => 350, 'specs' => ['Fabric' => 'Climacool Stretch', 'Fit' => 'Tapered', 'Pockets' => 'Zip Side Pockets']],

            ['name' => 'Nepal Organic Himalayan Tea 500g', 'category' => 'groceries-essentials', 'brand' => null, 'short' => 'Hand-picked high-altitude black tea with a rich malty aroma.', 'description' => 'Grown in the hills of Nepal and packed fresh for a fragrant, full-bodied cup of chiya.', 'price' => 85000, 'compare' => 95000, 'stock' => 60, 'weight' => 520, 'specs' => ['Weight' => '500 g', 'Origin' => 'Nepal', 'Type' => 'Organic Black Tea', 'Shelf Life' => '18 Months']],
            ['name' => 'Lumbini Organic Brown Rice 2kg', 'category' => 'groceries-essentials', 'brand' => null, 'short' => 'Unpolished whole-grain brown rice from Terai farms.', 'description' => 'Nutritious, fiber-rich brown rice harvested by partner farmers in Lumbini Province.', 'price' => 38000, 'compare' => 42000, 'stock' => 80, 'weight' => 2050, 'specs' => ['Weight' => '2 kg', 'Origin' => 'Lumbini, Nepal', 'Type' => 'Unpolished Brown Rice']],
            ['name' => 'Himalayan Pure Honey 1L', 'category' => 'groceries-essentials', 'brand' => null, 'short' => 'Raw wildflower honey collected from Himalayan apiaries.', 'description' => 'Unprocessed, chemical-free honey with natural pollen and a distinct mountain floral flavor.', 'price' => 185000, 'compare' => 210000, 'stock' => 40, 'weight' => 1150, 'specs' => ['Volume' => '1 Litre', 'Origin' => 'Himalayan Region, Nepal', 'Type' => 'Raw Wildflower Honey']],
            ['name' => 'Nepal Premium Roast Coffee 250g', 'category' => 'groceries-essentials', 'brand' => null, 'short' => 'Medium-dark roast Arabica from Nepal hill farms.', 'description' => 'Smooth, chocolatey Arabica beans roasted in small batches for a balanced morning brew.', 'price' => 145000, 'compare' => 165000, 'new' => true, 'stock' => 45, 'weight' => 270, 'specs' => ['Weight' => '250 g', 'Origin' => 'Nepal', 'Roast' => 'Medium-Dark', 'Bean' => '100% Arabica']],

            ['name' => 'Himalayan Rose Water Toner 200ml', 'category' => 'beauty-personal-care', 'brand' => null, 'short' => 'Alcohol-free steam-distilled rose water for fresh, balanced skin.', 'description' => 'A gentle everyday toner made from Nepali Damask roses to hydrate and soothe skin.', 'price' => 65000, 'compare' => 75000, 'stock' => 50, 'weight' => 240, 'specs' => ['Volume' => '200 ml', 'Skin Type' => 'All Skin Types', 'Key Ingredient' => 'Steam-Distilled Rose']],
            ['name' => 'Nepali Ayurvedic Hair Oil 200ml', 'category' => 'beauty-personal-care', 'brand' => null, 'short' => 'Herbal hair oil with amla, bhringraj and mustard oil.', 'description' => 'Traditional Himalayan herbal blend that nourishes the scalp and strengthens hair naturally.', 'price' => 78000, 'compare' => 90000, 'stock' => 42, 'weight' => 250, 'specs' => ['Volume' => '200 ml', 'Herbs' => 'Amla, Bhringraj, Neem', 'Type' => 'Ayurvedic']],
            ['name' => 'Organic Aloe Vera Face Wash 150ml', 'category' => 'beauty-personal-care', 'brand' => null, 'short' => 'Soap-free gel cleanser with 90% aloe vera.', 'description' => 'Removes daily impurities without stripping moisture, ideal for humid Kathmandu days.', 'price' => 55000, 'compare' => 65000, 'stock' => 55, 'weight' => 180, 'specs' => ['Volume' => '150 ml', 'Key Ingredient' => 'Aloe Vera', 'Formula' => 'Sulfate-Free']],
            ['name' => 'Solar Shield Sunscreen SPF 50', 'category' => 'beauty-personal-care', 'brand' => null, 'short' => 'Broad-spectrum SPF 50 sunscreen suited to high-altitude UV.', 'description' => 'Lightweight, non-greasy sun protection designed for Nepal sunshine and mountain travel.', 'price' => 125000, 'compare' => 145000, 'stock' => 38, 'weight' => 120, 'specs' => ['Volume' => '100 ml', 'SPF' => '50 PA++++', 'Finish' => 'Matte']],

            ['name' => 'LG 20L Solo Microwave Oven', 'category' => 'home-kitchen', 'brand' => 'lg', 'short' => 'Compact 20L microwave with Smart Auto Cook menus.', 'description' => 'Easy-to-use countertop microwave with even heating and child lock safety.', 'price' => 2890000, 'compare' => 3200000, 'stock' => 14, 'weight' => 10500, 'specs' => ['Capacity' => '20 Litres', 'Power' => '700W', 'Control' => 'Touch Panel', 'Warranty' => '1 Year LG Nepal']],
            ['name' => 'Samsung Non-Stick Cookware Set', 'category' => 'home-kitchen', 'brand' => 'samsung', 'short' => '5-piece induction-compatible cookware set with durable coating.', 'description' => 'Complete everyday cooking set with ergonomic cool-touch handles and easy cleaning.', 'price' => 1850000, 'compare' => 2100000, 'stock' => 20, 'weight' => 4200, 'specs' => ['Pieces' => '5', 'Compatibility' => 'Induction & Gas', 'Coating' => 'PFOA-Free Non-Stick']],
            ['name' => 'Borosilicate Glass Storage Set', 'category' => 'home-kitchen', 'brand' => null, 'short' => 'Airtight glass containers with locking lids, set of 6.', 'description' => 'Oven and microwave-safe glass containers that keep pantry staples fresh.', 'price' => 650000, 'compare' => 780000, 'stock' => 32, 'weight' => 2400, 'specs' => ['Pieces' => '6', 'Material' => 'Borosilicate Glass', 'Lids' => 'Airtight BPA-Free']],
            ['name' => 'Electric Kettle 1.8L', 'category' => 'home-kitchen', 'brand' => 'lg', 'short' => 'Fast-boil 1800W kettle with auto shut-off and boil-dry protection.', 'description' => 'Boil water for chiya and coffee quickly with a cool-touch handle and stainless steel interior.', 'price' => 320000, 'compare' => 380000, 'stock' => 4, 'weight' => 950, 'specs' => ['Capacity' => '1.8 Litres', 'Power' => '1800W', 'Safety' => 'Auto Shut-Off']],

            ['name' => 'Nepali Grammar & Composition Guide', 'category' => 'books-stationery', 'brand' => null, 'short' => 'Comprehensive Nepali grammar reference for school and competitive exams.', 'description' => 'Clear explanations, examples and practice exercises aligned with Nepal curriculum.', 'price' => 45000, 'compare' => 50000, 'stock' => 50, 'weight' => 420, 'specs' => ['Language' => 'Nepali', 'Pages' => '312', 'Binding' => 'Paperback']],
            ['name' => 'The Mountain Chronicles', 'category' => 'books-stationery', 'brand' => null, 'short' => 'A gripping novel of friendship and adventure in the Nepali Himalayas.', 'description' => 'An acclaimed contemporary Nepali story of trekking, family and resilience.', 'price' => 95000, 'compare' => 110000, 'best_seller' => true, 'stock' => 4, 'weight' => 320, 'specs' => ['Language' => 'English', 'Pages' => '248', 'Binding' => 'Paperback']],
            ['name' => 'Oxford English Dictionary', 'category' => 'books-stationery', 'brand' => null, 'short' => 'Compact dictionary with definitions, pronunciation and usage notes.', 'description' => 'Essential word reference for students, writers and exam preparation.', 'price' => 185000, 'compare' => 210000, 'stock' => 25, 'weight' => 780, 'specs' => ['Language' => 'English', 'Pages' => '960', 'Binding' => 'Hardcover']],
            ['name' => 'Mero Bazaar Notebook A5 Pack', 'category' => 'books-stationery', 'brand' => null, 'short' => 'Set of 3 ruled A5 notebooks with 100 GSM ivory pages.', 'description' => 'Smooth, bleed-resistant paper for journaling, class notes and planning.', 'price' => 25000, 'compare' => 30000, 'new' => true, 'stock' => 100, 'weight' => 480, 'specs' => ['Size' => 'A5', 'Pages' => '160 per notebook', 'Paper' => '100 GSM']],

            ['name' => 'Adidas Yoga Mat 6mm', 'category' => 'sports-outdoors', 'brand' => 'adidas', 'short' => 'Non-slip 6mm training mat with carrying strap.', 'description' => 'Cushioned grip for yoga, pilates and home workouts on any floor.', 'price' => 480000, 'compare' => 550000, 'stock' => 28, 'weight' => 1100, 'specs' => ['Thickness' => '6 mm', 'Length' => '183 cm', 'Material' => 'TPE']],
            ['name' => 'Himalayan Trekking Pole Pair', 'category' => 'sports-outdoors', 'brand' => null, 'short' => 'Lightweight adjustable carbon trekking poles for mountain trails.', 'description' => 'Collapsible poles with cork grips and tungsten tips for Annapurna and Everest Region treks.', 'price' => 1250000, 'compare' => 1450000, 'stock' => 16, 'weight' => 480, 'specs' => ['Material' => 'Carbon Fiber', 'Range' => '110-130 cm', 'Includes' => 'Pair + Rubber Tips']],
            ['name' => 'Adidas Dumbbell Set 10kg', 'category' => 'sports-outdoors', 'brand' => 'adidas', 'short' => 'Adjustable home strength set with two dumbbells and bar.', 'description' => 'Compact neoprene-coated free weights for full-body home training.', 'price' => 1650000, 'compare' => 1900000, 'stock' => 12, 'weight' => 10000, 'specs' => ['Total Weight' => '10 kg', 'Coating' => 'Neoprene', 'Includes' => '2 Dumbbells + Connector']],
            ['name' => 'Waterproof Hiking Backpack 35L', 'category' => 'sports-outdoors', 'brand' => null, 'short' => '35-litre rain-cover backpack with hydration sleeve.', 'description' => 'Ventilated back panel, trekking-pole loops and durable water-resistant fabric for Himalayan trails.', 'price' => 1850000, 'compare' => 2200000, 'stock' => 3, 'weight' => 1250, 'specs' => ['Volume' => '35 Litres', 'Material' => '420D Ripstop Nylon', 'Rain Cover' => 'Included']],

            ['name' => 'Sony WH-CH520 Wireless Headphones', 'category' => 'electronics-accessories', 'brand' => 'sony', 'short' => 'On-ear Bluetooth headphones with 50-hour battery and DSEE sound.', 'description' => 'Comfortable wireless listening with multipoint connection and USB-C fast charging.', 'price' => 890000, 'compare' => 1050000, 'featured' => true, 'stock' => 24, 'weight' => 147, 'specs' => ['Battery' => 'Up to 50 Hours', 'Connectivity' => 'Bluetooth 5.2', 'Charging' => 'USB-C', 'Warranty' => '1 Year Sony Nepal']],
            ['name' => 'Samsung 25W Super Fast Charger', 'category' => 'electronics-accessories', 'brand' => 'samsung', 'short' => 'USB-C PD 25W wall adapter with Super Fast Charging support.', 'description' => 'Compact original charger with intelligent power delivery and safety protection.', 'price' => 185000, 'compare' => 220000, 'stock' => 60, 'weight' => 90, 'specs' => ['Output' => '25W USB-C PD', 'Input' => '100-240V', 'Connector' => 'USB-C']],
            ['name' => 'Apple Lightning Cable 1m', 'category' => 'electronics-accessories', 'brand' => 'apple', 'short' => 'Genuine USB-C to Lightning braided cable, 1 metre.', 'description' => 'Reliable charging and data sync with Apple devices, certified for safe fast charging.', 'price' => 185000, 'compare' => 220000, 'stock' => 55, 'weight' => 45, 'specs' => ['Length' => '1 m', 'Connectors' => 'USB-C to Lightning', 'Certification' => 'MFi Certified']],
            ['name' => 'Xiaomi 10000mAh Power Bank', 'category' => 'electronics-accessories', 'brand' => 'xiaomi', 'short' => 'Slim 22.5W fast-charge power bank with dual output.', 'description' => 'Keep your phone charged through Kathmandu traffic and long bus rides across Nepal.', 'price' => 450000, 'compare' => 520000, 'best_seller' => true, 'stock' => 45, 'weight' => 220, 'specs' => ['Capacity' => '10000 mAh', 'Output' => '22.5W', 'Ports' => 'USB-C + USB-A']],
        ];
    }

    /**
     * @return array<string, Coupon>
     */
    private function seedCoupons(): array
    {
        $data = [
            ['WELCOME10', 'Welcome Offer', '10% off your first Mero Bazaar order, up to NPR 1,000.', 'percentage', 10, 100000, 100000, 500, 2],
            ['DASHAIN15', 'Dashain Celebration', '15% off festive shopping, up to NPR 2,500.', 'percentage', 15, 300000, 250000, 200, 2],
            ['FLAT500', 'Flat NPR 500 Off', 'Straight NPR 500 discount on orders above NPR 5,000.', 'fixed', 50000, 500000, null, 200, 2],
            ['NEWYEAR200', 'New Year Bonus', 'NPR 200 off orders above NPR 2,000.', 'fixed', 20000, 200000, null, 300, 2],
            ['BIGSAVE25', 'Big Save Weekend', '25% off big-ticket orders up to NPR 3,000.', 'percentage', 25, 1000000, 300000, 100, 1],
        ];

        $coupons = [];
        foreach ($data as [$code, $name, $description, $type, $value, $minOrder, $maxDiscount, $usageLimit, $perUserLimit]) {
            $coupons[$code] = Coupon::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => $description,
                    'type' => $type,
                    'value' => $value,
                    'min_order_amount' => $minOrder,
                    'max_discount_amount' => $maxDiscount,
                    'usage_limit' => $usageLimit,
                    'per_user_limit' => $perUserLimit,
                    'used_count' => 0,
                    'starts_at' => now()->subDays(30),
                    'expires_at' => now()->addDays(180),
                    'is_active' => true,
                ]
            );
        }

        return $coupons;
    }

    /**
     * Seed 20 realistic demo orders with exact reservation/conversion/release inventory accounting.
     *
     * @return array<int, OrderItem> Order items from delivered paid orders for verified reviews
     */
    private function seedOrders(array $catalog, array $gateways, array $shipping, array $coupons, User $superAdmin): array
    {
        $customers = User::where('role', 'customer')->orderBy('id')->get();
        $products = Product::where('status', 'published')->where('is_active', true)->orderBy('id')->get();
        $primaryImages = ProductImage::where('is_primary', true)->get()->keyBy('product_id');
        $shippingService = app(ShippingService::class);

        // Every paid demo order is Cash on Delivery. eSewa and Khalti demo orders stay unpaid, because
        // a wallet payment may only be recorded as paid after the real gateway has verified it.
        // [status, payment_method, payment_status, coupon, lines, days_ago, delivered_days_ago, shipping_code, carrier, tx_status, reservation_action]
        $plans = [
            ['pending', 'esewa', 'pending', null, 1, 1, null, 'standard', null, 'pending', 'active'],
            ['pending', 'khalti', 'pending', null, 2, 1, null, 'standard', null, 'pending', 'active'],
            ['pending', 'esewa', 'pending', 'WELCOME10', 1, 0, null, 'express', null, 'initiated', 'active'],
            ['confirmed', 'cod', 'pending', null, 1, 6, null, 'standard', null, 'pending', 'converted'],
            ['confirmed', 'cod', 'pending', null, 2, 5, null, 'standard', null, 'pending', 'converted'],
            ['processing', 'cod', 'pending', 'FLAT500', 1, 8, null, 'standard', null, 'pending', 'converted'],
            ['processing', 'cod', 'pending', 'NEWYEAR200', 2, 9, null, 'express', null, 'pending', 'converted'],
            ['shipped', 'cod', 'pending', null, 1, 12, null, 'standard', 'Pathao', 'pending', 'converted'],
            ['shipped', 'cod', 'pending', null, 2, 11, null, 'express', 'Kirana', 'pending', 'converted'],
            ['delivered', 'cod', 'paid', 'WELCOME10', 2, 18, 3, 'standard', 'Pathao', 'paid', 'converted'],
            ['delivered', 'cod', 'paid', null, 1, 19, 4, 'standard', 'Kirana', 'paid', 'converted'],
            ['delivered', 'cod', 'paid', 'DASHAIN15', 2, 22, 5, 'express', 'Aramex Nepal', 'paid', 'converted'],
            ['delivered', 'cod', 'paid', null, 1, 40, 20, 'standard', 'Pathao', 'paid', 'converted'],
            ['delivered', 'cod', 'paid', 'FLAT500', 2, 36, 12, 'standard', 'Kirana', 'paid', 'converted'],
            ['cancelled', 'esewa', 'pending', null, 1, 3, null, 'standard', null, 'failed', 'released'],
            ['cancelled', 'cod', 'pending', null, 1, 4, null, 'standard', null, 'cancelled', 'released'],
            ['pending', 'cod', 'pending', null, 2, 0, null, 'standard', null, 'pending', 'active'],
            ['returned', 'cod', 'refunded', null, 1, 30, 15, 'standard', 'Aramex Nepal', 'refunded', 'converted'],
            ['shipped', 'cod', 'pending', 'BIGSAVE25', 2, 7, null, 'express', 'Pathao', 'pending', 'converted'],
            ['delivered', 'cod', 'paid', 'WELCOME10', 2, 10, 2, 'express', 'Kirana', 'paid', 'converted'],
        ];

        $verifiedItems = [];
        $usedDeliveryProducts = [];
        $sequence = 0;

        foreach ($plans as $plan) {
            $sequence++;
            [
                $status, $paymentMethod, $paymentStatus, $couponCode,
                $lineCount, $daysAgo, $deliveredDaysAgo, $shippingCode,
                $carrier, $txStatus, $reservationAction,
            ] = $plan;

            $orderNumber = 'MB-'.now()->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            if (Order::where('order_number', $orderNumber)->exists()) {
                if ($status === 'delivered') {
                    $existingItems = OrderItem::whereHas('order', fn ($q) => $q->where('order_number', $orderNumber))->get();
                    foreach ($existingItems as $item) {
                        $verifiedItems[] = $item;
                    }
                }

                continue;
            }

            $customer = $customers[($sequence - 1) % $customers->count()];
            $address = $customer->defaultAddress();
            $addressSnapshot = $address ? $address->toSnapshot() : Address::factory()->make()->toSnapshot();
            $createdAt = now()->subDays($daysAgo)->subHours($sequence % 8);
            $deliveredAt = $deliveredDaysAgo !== null ? now()->subDays($deliveredDaysAgo) : null;
            $paidAt = $paymentStatus === 'paid' || $paymentStatus === 'refunded'
                ? ($deliveredAt ? $deliveredAt->copy() : $createdAt->copy()->addHours(2))
                : null;

            DB::transaction(function () use (
                $sequence, $orderNumber, $customer, $addressSnapshot, $createdAt, $deliveredAt, $paidAt,
                $status, $paymentMethod, $paymentStatus, $couponCode, $lineCount,
                $shippingCode, $carrier, $txStatus, $reservationAction,
                $products, $primaryImages, $shipping, $gateways, $coupons, $shippingService, $superAdmin,
                &$verifiedItems, &$usedDeliveryProducts
            ): void {
                $method = $shipping['methods'][$shippingCode];
                $gateway = $gateways[$paymentMethod];
                $coupon = $couponCode !== null ? $coupons[$couponCode] : null;

                // Pick distinct products with sufficient live stock, preferring unreviewed ones for delivered orders.
                $quantity = $sequence % 4 === 0 ? 2 : 1;
                $lineChoices = [];
                $offset = ($sequence * 7) % max(1, $products->count());

                for ($step = 0; $step < $products->count() && count($lineChoices) < $lineCount; $step++) {
                    $product = $products[($offset + $step) % $products->count()]->fresh();
                    $variant = null;

                    if ($product->has_variants) {
                        $variant = ProductVariant::where('product_id', $product->id)
                            ->where('is_active', true)
                            ->where('stock_quantity', '>=', $quantity)
                            ->orderBy('stock_quantity', 'desc')
                            ->first();
                        if ($variant === null) {
                            continue;
                        }
                    } elseif ((int) $product->stock_quantity < $quantity) {
                        continue;
                    }

                    if (($status === 'delivered' || $status === 'returned') && in_array($product->id, $usedDeliveryProducts, true)) {
                        continue;
                    }

                    $lineChoices[] = ['product' => $product, 'variant' => $variant];
                }

                $lines = [];
                $subtotal = 0;
                foreach ($lineChoices as $choice) {
                    $unitPrice = (int) ($choice['variant']?->price ?? $choice['product']->base_price);
                    $lines[] = [
                        'product' => $choice['product'],
                        'variant' => $choice['variant'],
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $unitPrice * $quantity,
                    ];
                    $subtotal += $unitPrice * $quantity;
                }

                if ($lines === []) {
                    throw new \RuntimeException('No seeded products available for demo order '.$orderNumber);
                }

                $discount = $coupon ? $coupon->discountFor($subtotal) : 0;
                $quote = $shippingService->quoteForMethod(
                    $method->id,
                    (string) ($addressSnapshot['province'] ?? 'Bagmati'),
                    $addressSnapshot['district'] ?? null,
                    $subtotal
                );
                $shippingAmount = $quote['amount'] ?? (int) $method->base_rate;
                $shippingZoneId = $quote['shipping_zone_id'] ?? null;
                $taxAmount = 0;
                $totalAmount = $subtotal - $discount + $shippingAmount + $taxAmount;

                $order = Order::create([
                    'order_number' => $orderNumber,
                    'user_id' => $customer->id,
                    'customer_name' => $addressSnapshot['full_name'] ?? $customer->name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $addressSnapshot['phone'] ?? $customer->phone,
                    'shipping_address' => $addressSnapshot,
                    'billing_address' => $addressSnapshot,
                    'shipping_method_id' => $method->id,
                    'shipping_method_name' => $method->name,
                    'shipping_zone_id' => $shippingZoneId,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'shipping_amount' => $shippingAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'currency' => 'NPR',
                    'status' => $status,
                    'payment_status' => $paymentStatus,
                    'payment_method' => $paymentMethod,
                    'payment_gateway_id' => $gateway?->id,
                    'paid_at' => $paidAt,
                    'idempotency_key' => 'seed-'.$orderNumber,
                    'stock_reserved' => false,
                    'reserved_until' => null,
                    'cancellation_reason' => $status === 'cancelled' ? ($paymentMethod === 'cod' ? 'Customer cancelled before dispatch.' : 'Payment window expired before verification.') : null,
                    'cancelled_at' => $status === 'cancelled' ? $createdAt->copy()->addHours(1) : null,
                    'delivered_at' => $deliveredAt,
                    'notes' => $sequence % 3 === 0 ? 'Please call before delivery.' : null,
                    'admin_notes' => null,
                ]);
                $this->stamp($order, $createdAt);

                $createdItems = [];
                foreach ($lines as $line) {
                    $product = $line['product'];
                    $variant = $line['variant'];
                    $primaryImage = $primaryImages->get($product->id);

                    $item = OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_variant_id' => $variant?->id,
                        'product_name' => $product->name,
                        'variant_name' => $variant?->name,
                        'sku' => $variant?->sku ?? $product->sku,
                        'unit_price' => $line['unit_price'],
                        'quantity' => $line['quantity'],
                        'total_price' => $line['total_price'],
                        'attributes' => $variant?->attributes,
                        'image' => $primaryImage?->path,
                    ]);
                    $this->stamp($item, $createdAt);
                    $createdItems[] = $item;

                    if ($status === 'delivered' && ! in_array($product->id, $usedDeliveryProducts, true)) {
                        $usedDeliveryProducts[] = $product->id;
                        $verifiedItems[] = $item;
                    }
                }

                if ($coupon && $discount > 0) {
                    $usage = CouponUsage::create([
                        'coupon_id' => $coupon->id,
                        'user_id' => $customer->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discount,
                    ]);
                    $this->stamp($usage, $createdAt);
                    $coupon->forceFill(['used_count' => (int) $coupon->used_count + 1])->save();
                }

                // Reserve stock exactly once (decrements stock + writes reservation & reservation movement).
                $this->reserveOrderStock($order, $lines, $createdAt, $reservationAction === 'active' ? now()->addMinutes(25) : $createdAt->copy()->addMinutes(30));

                if ($reservationAction === 'converted') {
                    $this->convertOrderReservations($order, $createdAt, $superAdmin);
                } elseif ($reservationAction === 'released') {
                    $this->releaseOrderReservations($order, $createdAt->copy()->addMinutes(10), $superAdmin);
                }

                $history = ['pending'];
                if (in_array($status, ['confirmed', 'processing', 'shipped', 'delivered', 'returned'], true)) {
                    $history[] = 'confirmed';
                }
                if (in_array($status, ['processing', 'shipped', 'delivered', 'returned'], true)) {
                    $history[] = 'processing';
                }
                if (in_array($status, ['shipped', 'delivered', 'returned'], true)) {
                    $history[] = 'shipped';
                }
                if (in_array($status, ['delivered', 'returned'], true)) {
                    $history[] = 'delivered';
                }
                if ($status === 'returned') {
                    $history[] = 'returned';
                }
                if ($status === 'cancelled') {
                    $history[] = 'cancelled';
                }

                $previous = null;
                foreach ($history as $stepIndex => $step) {
                    $at = $createdAt->copy()->addHours($stepIndex * 6);
                    if ($deliveredAt && $step === 'delivered') {
                        $at = $deliveredAt;
                    }
                    $historyRow = OrderStatusHistory::create([
                        'order_id' => $order->id,
                        'user_id' => $step === 'pending' ? $customer->id : $superAdmin->id,
                        'type' => 'status',
                        'status' => $step,
                        'previous_status' => $previous,
                        'note' => match ($step) {
                            'pending' => 'Order placed via '.strtoupper($paymentMethod).'.',
                            'confirmed' => 'Order confirmed by Mero Bazaar.',
                            'processing' => 'Packed and queued for dispatch.',
                            'shipped' => 'Handed over to '.$carrier.'.',
                            'delivered' => 'Delivered to customer.',
                            'returned' => 'Returned and refund processed.',
                            'cancelled' => 'Order cancelled.',
                            default => null,
                        },
                    ]);
                    $this->stamp($historyRow, $at);
                    $previous = $step;
                }

                if ($carrier !== null && in_array($status, ['shipped', 'delivered', 'returned'], true)) {
                    $shippedAt = $createdAt->copy()->addDays(1);
                    $shipment = Shipment::create([
                        'order_id' => $order->id,
                        'shipping_method_id' => $method->id,
                        'tracking_number' => 'MBPK-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
                        'carrier' => $carrier,
                        'status' => in_array($status, ['delivered', 'returned'], true) ? 'delivered' : 'in_transit',
                        'shipped_at' => $shippedAt,
                        'delivered_at' => $deliveredAt,
                        'estimated_delivery_at' => $createdAt->copy()->addDays(3),
                        'notes' => null,
                    ]);
                    $this->stamp($shipment, $shippedAt);
                }

                if ($gateway !== null) {
                    $txData = [
                        'order_id' => $order->id,
                        'payment_gateway_id' => $gateway->id,
                        'user_id' => $customer->id,
                        'amount' => $totalAmount,
                        'currency' => 'NPR',
                        'status' => $txStatus,
                        'transaction_uuid' => $paymentMethod === 'esewa' ? (string) Str::uuid() : null,
                        'pidx' => null,
                        'gateway_transaction_id' => null,
                        'payment_url' => null,
                        'request_payload' => ['order_number' => $orderNumber, 'amount' => $totalAmount],
                        'response_payload' => null,
                        'verified_at' => in_array($txStatus, ['paid', 'refunded'], true) ? $paidAt : null,
                        'paid_at' => in_array($txStatus, ['paid', 'refunded'], true) ? $paidAt : null,
                        'failed_at' => $txStatus === 'failed' ? $createdAt->copy()->addMinutes(30) : null,
                        'failure_reason' => $txStatus === 'failed' ? 'Payment not completed before reservation expiry.' : null,
                        'idempotency_key' => 'seed-tx-'.$orderNumber,
                    ];
                    $transaction = PaymentTransaction::create($txData);
                    $this->stamp($transaction, $createdAt);

                    if ($txStatus === 'paid') {
                        $event = PaymentEvent::create([
                            'payment_transaction_id' => $transaction->id,
                            'order_id' => $order->id,
                            'payment_gateway_id' => $gateway->id,
                            'event_type' => 'cod.collected',
                            'status' => 'paid',
                            'signature_valid' => null,
                            'amount_expected' => $totalAmount,
                            'amount_received' => $totalAmount,
                            'payload' => ['gateway' => $paymentMethod, 'order_number' => $orderNumber],
                            'ip_address' => '127.0.0.1',
                        ]);
                        $this->stamp($event, $paidAt ?? $createdAt);
                    }

                    if ($status === 'returned') {
                        $refund = Refund::create([
                            'refund_number' => 'RF-'.now()->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                            'request_token' => Str::random(64),
                            'order_id' => $order->id,
                            'payment_transaction_id' => $transaction->id,
                            'processed_by' => $superAdmin->id,
                            'amount' => $totalAmount,
                            'reason' => 'Item returned within the 7-day return window.',
                            'method' => 'cash',
                            'is_partial' => false,
                            'status' => 'completed',
                            'gateway_reference' => 'DEMO-CASH-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                            'mobile' => $customer->phone,
                            'gateway_response' => null,
                            'processed_at' => $deliveredAt?->copy()->addDay() ?? now()->subDays(2),
                            'failure_reason' => null,
                        ]);
                        $this->stamp($refund, $deliveredAt?->copy()->addDay() ?? now()->subDays(2));
                    }
                }
            });
        }

        // One active return request on a recent delivered order (within the 7-day return window).
        $recentDelivered = Order::where('status', 'delivered')
            ->whereNotNull('delivered_at')
            ->where('delivered_at', '>=', now()->subDays(7))
            ->with('items')
            ->first();

        if ($recentDelivered && ! ReturnRequest::where('order_id', $recentDelivered->id)->exists()) {
            $firstItem = $recentDelivered->items->first();
            ReturnRequest::create([
                'return_number' => 'RT-'.now()->format('Ymd').'-0001',
                'order_id' => $recentDelivered->id,
                'user_id' => $recentDelivered->user_id,
                'status' => 'requested',
                'reason' => 'Size / fit issue',
                'description' => 'The item arrived in good condition but the size is not right for me. I would like to request a return and refund within the 7-day window.',
                'resolution' => 'refund',
                'refund_amount' => $firstItem?->total_price ?? $recentDelivered->total_amount,
                'items' => $firstItem ? [[
                    'order_item_id' => $firstItem->id,
                    'product_id' => $firstItem->product_id,
                    'name' => $firstItem->product_name,
                    'quantity' => $firstItem->quantity,
                ]] : [],
                'admin_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
        }

        return $verifiedItems;
    }

    /**
     * Decrement stock once per reserved line and create matching reservation + movement rows.
     *
     * @param  array<int, array{product: Product, variant: ?ProductVariant, quantity: int, unit_price: int, total_price: int}>  $lines
     */
    private function reserveOrderStock(Order $order, array $lines, Carbon $at, Carbon $expiresAt): void
    {
        foreach ($lines as $line) {
            $product = $line['product'];
            $variant = $line['variant'];
            $quantity = $line['quantity'];

            if ($variant !== null) {
                $before = (int) $variant->stock_quantity;
                $updated = ProductVariant::whereKey($variant->id)
                    ->where('stock_quantity', '>=', $quantity)
                    ->update(['stock_quantity' => DB::raw('stock_quantity - '.$quantity)]);
                if ($updated !== 1) {
                    throw new \RuntimeException('Insufficient seeded variant stock for '.$variant->sku);
                }
                $after = $before - $quantity;
                $product->syncAggregateStock();
            } else {
                $before = (int) $product->stock_quantity;
                $updated = Product::whereKey($product->id)
                    ->where('stock_quantity', '>=', $quantity)
                    ->update(['stock_quantity' => DB::raw('stock_quantity - '.$quantity)]);
                if ($updated !== 1) {
                    throw new \RuntimeException('Insufficient seeded stock for '.$product->sku);
                }
                $after = $before - $quantity;
            }

            $reservation = StockReservation::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
                'status' => 'active',
                'expires_at' => $expiresAt,
                'released_at' => null,
            ]);
            $this->stamp($reservation, $at);

            $movement = InventoryMovement::create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'type' => 'reservation',
                'quantity' => -$quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => 'Reserved for order '.$order->order_number,
                'reference' => $order->order_number,
            ]);
            $this->stamp($movement, $at);
        }

        $order->forceFill([
            'stock_reserved' => true,
            'reserved_until' => $expiresAt,
        ])->save();
    }

    private function convertOrderReservations(Order $order, Carbon $at, User $superAdmin): void
    {
        $active = StockReservation::where('order_id', $order->id)->where('status', 'active')->get();

        foreach ($active as $reservation) {
            $reservation->forceFill(['status' => 'converted'])->save();
        }

        $order->forceFill(['stock_reserved' => false, 'reserved_until' => null])->save();

        $hasMarker = OrderStatusHistory::where('order_id', $order->id)->where('type', 'sale_counted')->exists();
        if (! $hasMarker) {
            $marker = OrderStatusHistory::create([
                'order_id' => $order->id,
                'user_id' => $superAdmin->id,
                'type' => 'sale_counted',
                'status' => $order->status,
                'note' => 'Sales quantity recorded once on stock conversion.',
            ]);
            $this->stamp($marker, $at);

            foreach ($order->items as $item) {
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('sold_count', (int) $item->quantity);
                }
            }
        }
    }

    private function releaseOrderReservations(Order $order, Carbon $at, User $superAdmin): void
    {
        $active = StockReservation::where('order_id', $order->id)->where('status', 'active')->get();

        foreach ($active as $reservation) {
            $flipped = StockReservation::whereKey($reservation->id)
                ->where('status', 'active')
                ->update(['status' => 'released', 'released_at' => $at, 'updated_at' => $at]);
            if ($flipped !== 1) {
                continue;
            }

            $product = Product::find($reservation->product_id);
            $variant = $reservation->product_variant_id ? ProductVariant::find($reservation->product_variant_id) : null;
            $quantity = (int) $reservation->quantity;

            if ($variant !== null) {
                $before = (int) $variant->stock_quantity;
                ProductVariant::whereKey($variant->id)->increment('stock_quantity', $quantity);
                $after = $before + $quantity;
                $product?->syncAggregateStock();
            } elseif ($product !== null) {
                $before = (int) $product->stock_quantity;
                Product::whereKey($product->id)->increment('stock_quantity', $quantity);
                $after = $before + $quantity;
            } else {
                continue;
            }

            $movement = InventoryMovement::create([
                'product_id' => $reservation->product_id,
                'product_variant_id' => $reservation->product_variant_id,
                'user_id' => $superAdmin->id,
                'order_id' => $order->id,
                'type' => 'release',
                'quantity' => $quantity,
                'stock_before' => $before,
                'stock_after' => $after,
                'reason' => 'Released reservation for order '.$order->order_number,
                'reference' => $order->order_number,
            ]);
            $this->stamp($movement, $at);
        }

        $order->forceFill(['stock_reserved' => false, 'reserved_until' => null])->save();
    }

    /**
     * @param  array<int, OrderItem>  $verifiedItems
     */
    private function seedReviews(array $verifiedItems, User $superAdmin): void
    {
        $reviewsData = [
            [5, 'Exactly as described', 'Fast delivery to Kathmandu and excellent packaging. The quality is great for the price.'],
            [5, 'Great value in Nepal', 'Ordered online and received it in two days. Authentic product with proper warranty card.'],
            [4, 'Good overall', 'Solid build and works well. Courier called before delivery as requested.'],
            [5, 'Highly recommended', 'Better than expected. Mero Bazaar packaging was neat and the invoice was included.'],
            [4, 'Satisfied', 'Arrived on time in Pokhara. Would order again during the next sale.'],
            [5, 'Best online shopping experience', 'Easy Cash on Delivery and helpful support over the phone.'],
            [3, 'Decent but could improve', 'Product is fine, though delivery took an extra day outside the valley.'],
            [5, 'Worth every rupee', 'Genuine item, well packed and fairly priced in NPR.'],
            [4, 'Nice quality', 'Matches the listing photos and arrived without any damage.'],
            [5, 'Will buy again', 'Smooth checkout and quick dispatch from the Kathmandu warehouse.'],
        ];

        $selected = [];
        $seenPairs = [];

        foreach ($verifiedItems as $item) {
            if (count($selected) >= 10) {
                break;
            }
            $userId = $item->order?->user_id;
            $key = $userId.':'.$item->product_id;
            if (isset($seenPairs[$key]) || $userId === null || $item->product_id === null) {
                continue;
            }
            $seenPairs[$key] = true;
            $selected[] = ['user_id' => $userId, 'product_id' => $item->product_id, 'order_item_id' => $item->id, 'verified' => true];
        }

        $reviewedProducts = [];
        foreach (array_slice($selected, 0, 10) as $index => $choice) {
            [$rating, $title, $comment] = $reviewsData[$index];

            Review::firstOrCreate(
                ['user_id' => $choice['user_id'], 'product_id' => $choice['product_id']],
                [
                    'order_item_id' => $choice['order_item_id'],
                    'rating' => $rating,
                    'title' => $title,
                    'comment' => $comment,
                    'is_verified_purchase' => $choice['verified'],
                    'is_approved' => true,
                    'approved_at' => now()->subDays(2),
                    'approved_by' => $superAdmin->id,
                ]
            );

            $reviewedProducts[$choice['product_id']] = true;
        }

        foreach (array_keys($reviewedProducts) as $productId) {
            Review::recalculateProductRating((int) $productId);
        }
    }

    private function seedContent(): void
    {
        $bannerData = [
            ['Dashain & Tihar Mega Sale', 'Up to 25% off across Nepal', 'Celebrate the festival season with deals on smartphones, home appliances and everyday essentials. Free delivery on orders above NPR 5,000.', 'FESTIVE OFFER', 'Shop Festival Deals', '/shop', 'banners/dashain-sale.jpg', '#fef3c7', '#b45309'],
            ['Your Market, Your Choice', 'Genuine products, honest NPR prices', 'Shop 40+ curated products with Cash on Delivery and 7-day easy returns anywhere in Nepal.', 'NEW ARRIVALS', 'Explore Catalog', '/shop', 'banners/hero-welcome.jpg', '#eef4ff', '#1e3a8a'],
            ['Free Nationwide Delivery', 'Orders above NPR 5,000', 'From Kathmandu to Surkhet and Dhangadhi, we deliver to all 7 provinces with trusted local couriers.', 'DELIVERY', 'See Shipping Policy', '/pages/shipping-policy', 'banners/free-delivery.jpg', '#ecfdf5', '#047857'],
        ];

        foreach ($bannerData as $index => [$title, $subtitle, $description, $badge, $ctaText, $ctaUrl, $image, $bg, $accent]) {
            $this->generateImage($image, '', 'Mero Bazaar', 1200, 450, $bg, $accent);

            Banner::firstOrCreate(
                ['title' => $title, 'placement' => 'hero'],
                [
                    'subtitle' => $subtitle,
                    'description' => $description,
                    'badge_text' => $badge,
                    'image' => $image,
                    'mobile_image' => null,
                    'cta_text' => $ctaText,
                    'cta_url' => $ctaUrl,
                    'secondary_cta_text' => 'Our Story',
                    'secondary_cta_url' => '/pages/about-us',
                    'placement' => 'hero',
                    'sort_order' => $index + 1,
                    'starts_at' => now()->subDays(10),
                    'ends_at' => now()->addDays(90),
                    'is_active' => true,
                ]
            );
        }

        $blogCategoryData = [
            ['Shopping Guides', 'shopping-guides', 'Practical buying guides for gadgets, appliances and everyday goods in Nepal.'],
            ['Nepal Deals', 'nepal-deals', 'Festival offers, coupon tips and seasonal savings in NPR.'],
            ['Tech & Gadgets', 'tech-gadgets', 'Reviews and comparisons of phones, laptops and accessories.',
            ],
            ['Living Well', 'living-well', 'Home, wellness and organic living ideas for Nepali households.'],
        ];

        $blogCategories = [];
        foreach ($blogCategoryData as [$name, $slug, $description]) {
            $blogCategories[$slug] = BlogCategory::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description, 'is_active' => true]
            );
        }

        $authors = User::admins()->orderBy('id')->get();
        $blogData = [
            ['How to Choose the Right Smartphone Under NPR 60,000 in Nepal', 'smartphone-under-60000-nepal', 'shopping-guides', 'Compare battery life, camera quality, 5G support and official warranty before you buy your next phone.', '<p>Shopping for a smartphone in Nepal means balancing upfront NPR budget against warranty support and battery life for frequent power cuts.</p><h2>What matters most</h2><ul><li>At least 5000mAh battery and 25W fast charging</li><li>Official brand warranty valid in Nepal</li><li>5G readiness for future networks</li></ul><p>Always confirm the seller provides a proper tax invoice for warranty claims.</p>', ['smartphones', 'nepal'], 12],
            ['eSewa vs Khalti vs Cash on Delivery: Which Should You Use?', 'esewa-khalti-cod-guide', 'nepal-deals', 'A quick guide to payment options available at Mero Bazaar and how to keep your transactions safe.', '<p>Mero Bazaar supports Cash on Delivery across Nepal, plus eSewa and Khalti once configured by the store administrator.</p><h2>Choosing a method</h2><p>COD lets you inspect your parcel before paying the courier. Digital wallets are faster and let you track payment verification instantly in your account.</p>', ['payments', 'esewa', 'khalti'], 10],
            ['7 Everyday Nepali Kitchen Upgrades Under NPR 2,000', 'kitchen-upgrades-under-2000', 'living-well', 'Small, practical upgrades that make daily cooking and chiya time easier.', '<p>You do not need a full renovation to make your kitchen more efficient.</p><ul><li>Airtight glass storage jars</li><li>A fast-boil electric kettle</li><li>Durable non-stick cookware basics</li></ul><p>All of these are available with nationwide delivery and 7-day returns.</p>', ['kitchen', 'budget'], 9],
            ['Understanding Nepal Warranty on Laptops and Appliances', 'nepal-warranty-guide', 'tech-gadgets', 'Official vs shop warranty, invoice requirements and how to claim service without surprises.', '<p>Before buying an expensive laptop or inverter AC, check whether the warranty is officially honored in Nepal.</p><h2>Keep these documents</h2><p>Your Mero Bazaar invoice, original box and serial number are required for authorized service centers.</p>', ['warranty', 'laptops'], 18],
            ['Packing for a Himalayan Trek: Essential Gear Checklist', 'himalayan-trek-gear-checklist', 'living-well', 'From trekking poles to rain covers, pack smart for Annapurna and Everest Region trails.', '<p>Good gear makes a mountain trek safer and far more enjoyable.</p><ul><li>Adjustable carbon trekking poles</li><li>Waterproof 35L backpack with rain cover</li><li>High-UV sunscreen and layered clothing</li></ul>', ['trekking', 'outdoors'], 24],
            ['Dashain Shopping Checklist: Smart Savings With Coupons', 'dashain-shopping-checklist', 'nepal-deals', 'Plan your festive shopping in NPR and stack value with our seasonal coupon codes.', '<p>Festive shopping is easier when you plan a list and watch for coupon codes such as DASHAIN15 and WELCOME10.</p><p>Orders above NPR 5,000 qualify for free standard delivery across all seven provinces.</p>', ['dashain', 'coupons'], 5],
        ];

        foreach ($blogData as $index => [$title, $slug, $categorySlug, $excerpt, $content, $tags, $daysAgo]) {
            $image = 'blog/'.$slug.'.jpg';
            $this->generateImage($image, $title, 'Mero Bazaar Blog', 1000, 600, '#eef4ff', '#1e3a8a');

            BlogPost::firstOrCreate(
                ['slug' => $slug],
                [
                    'blog_category_id' => $blogCategories[$categorySlug]->id,
                    'author_id' => $authors[$index % max(1, $authors->count())]?->id,
                    'title' => $title,
                    'excerpt' => $excerpt,
                    'content' => SafeHtml::clean($content),
                    'featured_image' => $image,
                    'tags' => $tags,
                    'status' => 'published',
                    'is_featured' => $index < 2,
                    'published_at' => now()->subDays($daysAgo),
                    'views_count' => 120 + ($index * 37),
                    'meta_title' => $title.' | Mero Bazaar',
                    'meta_description' => $excerpt,
                ]
            );
        }

        $faqData = [
            ['Do you deliver outside Kathmandu Valley?', 'Yes. We deliver to all 7 provinces and major districts of Nepal including Pokhara, Biratnagar, Bharatpur, Janakpur, Bhairahawa, Surkhet and Dhangadhi using Pathao, Kirana and Aramex Nepal.', 'Delivery', 1],
            ['How long does delivery take?', 'Inside Kathmandu Valley, standard delivery usually takes 1–3 business days. Nationwide standard delivery takes 2–5 business days, and remote hill/mountain districts may take 4–7 business days. Express Delivery arrives in 1–2 business days in major cities.', 'Delivery', 2],
            ['Is shipping free?', 'Standard delivery is free on orders of NPR 5,000 or more. Below that, Kathmandu District starts at NPR 60 and nationwide shipping starts at NPR 100. Store Pickup at New Road, Kathmandu is always free.', 'Delivery', 3],
            ['Which payment methods are accepted?', 'Cash on Delivery is available nationwide. eSewa and Khalti wallet payments can be enabled by the store administrator from the payment gateway settings and are supported with instant verification.', 'Payments', 4],
            ['Can I pay cash when my order arrives?', 'Yes. Cash on Delivery is enabled by default. Please keep the exact amount in NPR ready for the courier and inspect your parcel before signing.', 'Payments', 5],
            ['How do I track my order?', 'Open My Account → Orders to view live statuses (Pending, Confirmed, Processing, Shipped, Delivered). Shipped orders include the courier name and tracking number, and you also receive status notifications.', 'Orders', 6],
            ['What is your return and refund policy?', 'Eligible items can be returned within 7 days of delivery in original packaging with your invoice. Once inspected, refunds are issued to eSewa, Khalti or via bank transfer for COD orders within 5–10 business days.', 'Returns', 7],
            ['How long is the online payment reservation?', 'Unpaid online orders reserve stock for 30 minutes. If payment is not completed in that window, the reservation is released automatically and the pending order is cancelled.', 'Orders', 8],
            ['Are products covered by warranty?', 'Branded electronics and appliances include official Nepal warranty when stated on the product page. Keep your Mero Bazaar tax invoice and warranty card for service claims.', 'Warranty', 9],
            ['How can I contact customer support?', 'Email support@merobazaar.com.np, call +977-1-5970123, or use the Contact Us form. Our team replies Sunday to Friday, 9 AM – 6 PM NST.', 'General', 10],
        ];

        foreach ($faqData as [$question, $answer, $category, $sortOrder]) {
            Faq::firstOrCreate(
                ['question' => $question],
                ['answer' => $answer, 'category' => $category, 'sort_order' => $sortOrder, 'is_active' => true]
            );
        }
    }

    private function seedNotificationsAndActivity(User $superAdmin): void
    {
        $subscribers = [
            ['suman.gurung@example.com.np', 'Suman Gurung'],
            ['maya.thapa@example.com.np', 'Maya Thapa'],
            ['bikash.rai@example.com.np', 'Bikash Rai'],
            ['sabina.karki@example.com.np', 'Sabina Karki'],
            ['dipesh.paudel@example.com.np', 'Dipesh Paudel'],
        ];

        foreach ($subscribers as [$email, $name]) {
            NewsletterSubscriber::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'status' => 'active',
                    'token' => Str::random(64),
                    'subscribed_at' => now()->subDays(5),
                    'unsubscribed_at' => null,
                ]
            );
        }

        ContactMessage::firstOrCreate(
            ['email' => 'ramesh.adhikari@example.com.np', 'subject' => 'Question about delivery to Surkhet'],
            [
                'user_id' => null,
                'name' => 'Ramesh Adhikari',
                'phone' => '9858012345',
                'message' => 'Hello, how many days does standard delivery take to Birendranagar, Surkhet? Do you offer Cash on Delivery there?',
                'status' => 'new',
                'admin_notes' => null,
                'replied_at' => null,
                'replied_by' => null,
                'ip_address' => '127.0.0.1',
            ]
        );

        ContactMessage::firstOrCreate(
            ['email' => 'nisha.shrestha@example.com.np', 'subject' => 'Warranty claim for Samsung refrigerator'],
            [
                'user_id' => null,
                'name' => 'Nisha Shrestha',
                'phone' => '9841234567',
                'message' => 'I purchased a Samsung refrigerator last month and would like to confirm the official Nepal warranty card requirements.',
                'status' => 'replied',
                'admin_notes' => 'Confirmed 1-year product and 10-year compressor warranty with original tax invoice.',
                'replied_at' => now()->subDays(2),
                'replied_by' => $superAdmin->id,
                'ip_address' => '127.0.0.1',
            ]
        );

        $messages = [
            ['Welcome to Mero Bazaar!', 'Your account is ready. Explore genuine products across Nepal with Cash on Delivery.', '/shop', 'Start Shopping', 'marketing', 'sparkles', 'success'],
            ['Dashain & Tihar Sale is Live', 'Use code DASHAIN15 for 15% off festive shopping, and enjoy free delivery above NPR 5,000.', '/shop', 'Shop the Sale', 'promotion', 'gift', 'info'],
            ['Free Delivery Above NPR 5,000', 'Standard delivery is now free nationwide on orders of NPR 5,000 or more.', '/pages/shipping-policy', 'Read Shipping Policy', 'general', 'truck', 'info'],
            ['7-Day Easy Returns', 'Shop with confidence — eligible items can be returned within 7 days of delivery.', '/pages/return-refund-policy', 'Return Policy', 'order', 'arrow-uturn-left', 'success'],
            ['New Arrivals: Himalayan Essentials', 'Discover organic tea, pure honey and locally roasted Nepali coffee.', '/categories/groceries-essentials', 'Browse Groceries', 'marketing', 'sparkles', 'info'],
            ['Payment Gateway Maintenance Notice', 'eSewa and Khalti checkout will be available once merchant configuration is completed by the admin.', '/pages/faq', 'View FAQ', 'system', 'bell', 'warning'],
        ];

        $users = User::orderBy('id')->get();
        $now = now();

        foreach ($messages as $index => [$title, $message, $actionUrl, $actionText, $category, $icon, $level]) {
            $notifiable = $users[($index * 2) % $users->count()];

            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\StoreNotification',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id' => $notifiable->id,
                'data' => json_encode([
                    'title' => $title,
                    'message' => $message,
                    'body' => $message,
                    'action_url' => $actionUrl,
                    'url' => $actionUrl,
                    'action_text' => $actionText,
                    'category' => $category,
                    'icon' => $icon,
                    'level' => $level,
                    'mandatory' => false,
                ], JSON_UNESCAPED_UNICODE),
                'read_at' => null,
                'created_at' => $now->copy()->subHours($index * 4),
                'updated_at' => $now->copy()->subHours($index * 4),
            ]);
        }

        $firstOrder = Order::orderBy('id')->first();
        $firstProduct = Product::orderBy('id')->first();

        ActivityLog::record('settings.seeded', null, 'Initialized Mero Bazaar store settings.', ['currency' => 'NPR', 'tax_enabled' => false], $superAdmin->id);
        if ($firstOrder) {
            ActivityLog::record('order.created', $firstOrder, 'Seeded demo order '.$firstOrder->order_number.'.', ['total_amount' => $firstOrder->total_amount], $firstOrder->user_id);
        }
        if ($firstProduct) {
            ActivityLog::record('product.published', $firstProduct, 'Published catalog product '.$firstProduct->name.'.', ['sku' => $firstProduct->sku], $superAdmin->id);
        }
        ActivityLog::record('gateway.configured', null, 'Enabled Cash on Delivery as default payment gateway.', ['code' => 'cod'], $superAdmin->id);
        ActivityLog::record('content.published', null, 'Published policy pages, FAQs and blog articles.', ['locale' => 'en', 'currency' => 'NPR'], $superAdmin->id);
        ActivityLog::record('catalog.seeded', null, 'Generated local GD placeholder images for the catalog.', ['disk' => 'public'], $superAdmin->id);

        NotificationPreference::query()->whereDoesntHave('user')->delete();
    }

    private function generateImage(string $relativePath, string $label, string $subLabel = 'Mero Bazaar', int $width = 800, int $height = 800, string $bgHex = '#eef4ff', string $accentHex = '#1e3a8a'): string
    {
        ImageUploader::generatePlaceholder(
            Storage::disk('public')->path($relativePath),
            $label,
            $subLabel,
            $width,
            $height,
            $bgHex,
            $accentHex
        );

        return $relativePath;
    }

    private function stamp(Model $model, Carbon $at): void
    {
        $model->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
    }
}
