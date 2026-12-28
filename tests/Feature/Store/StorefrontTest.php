<?php

namespace Tests\Feature\Store;

use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public static function publicPages(): array
    {
        return array_combine($pages = [
            '/', '/shop', '/search?q=phone', '/categories', '/brands', '/cart', '/login', '/register', '/forgot-password',
            '/contact', '/faq', '/blog', '/track-order', '/sitemap.xml',
        ], array_map(fn (string $page): array => [$page], $pages));
    }

    #[DataProvider('publicPages')]
    public function test_public_page_renders_on_an_empty_store(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public function test_static_pages_render_their_stored_content_without_scripts(): void
    {
        foreach (['/about' => 'about-us', '/privacy-policy' => 'privacy-policy', '/terms-and-conditions' => 'terms-and-conditions', '/shipping-policy' => 'shipping-policy', '/return-policy' => 'return-refund-policy'] as $url => $slug) {
            Page::factory()->create(['slug' => $slug, 'is_published' => true, 'content' => '<p>Stored text for '.$slug.'</p><script>alert(1)</script>']);
            $this->get($url)->assertOk()->assertSee('Stored text for '.$slug)->assertDontSee('<script>alert(1)</script>', false);
        }
    }

    public function test_home_shows_database_content(): void
    {
        Banner::factory()->create(['title' => 'Winter sale', 'placement' => 'hero', 'is_active' => true, 'starts_at' => null, 'ends_at' => null]);
        $featured = Product::factory()->featured()->create();
        $draft = Product::factory()->featured()->draft()->create();

        $this->get('/')->assertOk()->assertSee('Winter sale')->assertSee($featured->name)->assertDontSee($draft->name);
    }

    public function test_shop_can_be_searched_filtered_and_sorted(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $cheap = Product::factory()->for($category)->create(['name' => 'Copper bottle', 'base_price' => 50000, 'stock_quantity' => 0]);
        $costly = Product::factory()->for($brand)->create(['name' => 'Steel kettle', 'base_price' => 500000]);

        $this->get('/shop?q=copper')->assertSee('Copper bottle')->assertDontSee('Steel kettle');
        $this->get('/categories/'.$category->slug)->assertSee('Copper bottle')->assertDontSee('Steel kettle');
        $this->get('/brands/'.$brand->slug)->assertSee('Steel kettle')->assertDontSee('Copper bottle');
        $this->get('/shop?min_price=1000')->assertSee('Steel kettle')->assertDontSee('Copper bottle');
        $this->get('/shop?availability=in_stock')->assertSee('Steel kettle')->assertDontSee('Copper bottle');
        $this->get('/shop?sort=price_desc')->assertSeeInOrder([$costly->name, $cheap->name]);
        $this->get('/shop?category[]=x&min_price=abc&sort=drop')->assertOk();
    }

    public function test_product_page_shows_details_and_hides_unpublished_products(): void
    {
        $product = Product::factory()->create(['description' => '<p>Good</p><img src=x onerror=alert(1)>', 'base_price' => 123400]);

        $this->get($product->url())->assertOk()->assertSee($product->name)->assertSee('Rs. 1,234.00')
            ->assertSee('application/ld+json', false)->assertDontSee('onerror', false);
        $this->get(Product::factory()->draft()->create()->url())->assertNotFound();
        $this->get(Product::factory()->create(['is_active' => false])->url())->assertNotFound();
    }

    public function test_blog_shows_published_posts_only(): void
    {
        $post = BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);
        $scheduled = BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);

        $this->get('/blog')->assertSee($post->title)->assertDontSee($scheduled->title);
        $this->get($post->url())->assertOk();
        $this->get($scheduled->url())->assertNotFound();
    }

    public function test_sitemap_lists_published_products(): void
    {
        $product = Product::factory()->create();
        $draft = Product::factory()->draft()->create();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');

        $this->assertNotFalse(simplexml_load_string($response->getContent()));
        $response->assertSee($product->url())->assertDontSee($draft->url());
    }

    public function test_maintenance_mode_blocks_customers_but_lets_administrators_log_in(): void
    {
        app(SettingsService::class)->set('store_maintenance_mode', true, 'boolean');
        $admin = User::factory()->admin()->create();

        $this->get('/shop')->assertStatus(503);
        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($admin);
        $this->get('/shop')->assertOk();
    }

    public function test_pages_adapt_to_small_screens(): void
    {
        $this->get('/')->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1">', false);
        $this->get('/login')->assertSee('width=device-width', false);
    }
}
