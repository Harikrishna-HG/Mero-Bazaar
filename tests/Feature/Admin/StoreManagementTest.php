<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Faq;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_coupons_convert_rupees_and_used_ones_cannot_be_deleted(): void
    {
        $base = ['is_active' => 1, 'per_user_limit' => 1];
        $this->post(route('admin.coupons.store'), [...$base, 'code' => 'flat50', 'type' => 'fixed', 'value' => '50.50', 'min_order_amount' => '1000'])->assertSessionHasNoErrors();
        $this->post(route('admin.coupons.store'), [...$base, 'code' => 'PCT', 'type' => 'percentage', 'value' => '15'])->assertSessionHasNoErrors();
        $this->post(route('admin.coupons.store'), [...$base, 'code' => 'BAD', 'type' => 'percentage', 'value' => '150'])->assertSessionHasErrors('value');

        $flat = Coupon::where('code', 'FLAT50')->sole();
        $this->assertSame([5050, 100000], [$flat->value, $flat->min_order_amount]);
        $this->assertSame(15, Coupon::where('code', 'PCT')->sole()->value);

        CouponUsage::factory()->create(['coupon_id' => $flat->id]);
        $this->delete(route('admin.coupons.destroy', $flat))->assertSessionHas('error');
        $this->assertModelExists($flat);
    }

    public function test_banner_needs_an_image_and_a_safe_link(): void
    {
        $data = ['title' => 'New year', 'placement' => 'hero', 'sort_order' => 0, 'is_active' => 1, 'cta_text' => 'Shop', 'cta_url' => '/shop'];
        $this->post(route('admin.banners.store'), [...$data, 'cta_url' => 'javascript:alert(1)'])->assertSessionHasErrors(['image', 'cta_url']);
        $this->post(route('admin.banners.store'), [...$data, 'image' => UploadedFile::fake()->image('b.jpg', 1200, 500)])->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists(Banner::sole()->image);
        $this->get('/')->assertSee('New year');
    }

    public function test_pages_can_be_edited_but_built_in_ones_not_removed_or_renamed(): void
    {
        $about = Page::factory()->create(['slug' => 'about-us']);
        $data = ['title' => 'About us', 'slug' => 'about-us', 'content' => '<p>New story</p>', 'is_published' => 1];

        $this->put(route('admin.pages.update', $about), $data)->assertSessionHasNoErrors();
        $this->get('/about')->assertSee('New story');
        $this->put(route('admin.pages.update', $about), [...$data, 'slug' => 'other'])->assertSessionHasErrors('slug');
        $this->delete(route('admin.pages.destroy', $about))->assertSessionHas('error');
        $this->assertModelExists($about);

        $this->post(route('admin.pages.store'), ['title' => 'Size guide', 'slug' => '', 'content' => 'Text', 'is_published' => 1]);
        $this->get('/pages/size-guide')->assertOk();
    }

    public function test_blog_post_is_published_with_author_and_tags(): void
    {
        $this->post(route('admin.blog-posts.store'), ['title' => 'Buying a phone', 'slug' => '', 'content' => '<p>Tips</p>', 'status' => 'published', 'tags' => 'phones, tips', 'is_featured' => 0])->assertSessionHasNoErrors();

        $post = BlogPost::sole();
        $this->assertSame([$this->admin->id, ['phones', 'tips']], [$post->author_id, $post->tags]);
        $this->get('/blog/buying-a-phone')->assertOk();
    }

    public function test_shipping_methods_zones_and_faqs_can_be_managed(): void
    {
        $this->post(route('admin.shipping-methods.store'), ['name' => 'Bike', 'code' => 'bike', 'base_rate' => '80', 'estimated_days_min' => 1, 'estimated_days_max' => 2, 'sort_order' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $method = ShippingMethod::sole();
        $this->post(route('admin.shipping-zones.store'), ['shipping_method_id' => $method->id, 'name' => 'Valley', 'province' => 'Bagmati', 'rate' => '60', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post(route('admin.shipping-zones.store'), ['shipping_method_id' => $method->id, 'name' => 'Bad', 'province' => 'Atlantis', 'rate' => '-1', 'is_active' => 1])->assertSessionHasErrors(['province', 'rate']);
        $this->assertSame([8000, 6000], [$method->base_rate, ShippingZone::sole()->rate]);

        $this->post(route('admin.faqs.store'), ['question' => 'Do you deliver?', 'answer' => 'Yes.', 'sort_order' => 1, 'is_active' => 1]);
        $this->get('/faq')->assertSee('Do you deliver?');
        $this->delete(route('admin.faqs.destroy', Faq::sole()));
        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_customer_accounts_can_be_managed_without_changing_roles(): void
    {
        $this->post(route('admin.customers.store'), ['name' => 'Asha Rai', 'email' => 'asha@example.com', 'phone' => '9841234567', 'password' => 'S3cure-pass-word', 'password_confirmation' => 'S3cure-pass-word', 'is_active' => 1, 'role' => 'super_admin'])->assertSessionHasNoErrors();
        $customer = User::where('email', 'asha@example.com')->sole();
        $this->assertTrue($customer->isCustomer());

        $this->delete(route('admin.customers.destroy', $customer));
        $this->assertFalse($customer->fresh()->is_active);
        $this->put(route('admin.customers.update', User::factory()->superAdmin()->create()), ['name' => 'X', 'email' => 'x@example.com', 'is_active' => 0])->assertNotFound();
    }

    public function test_messages_and_subscribers_can_be_processed(): void
    {
        $message = ContactMessage::factory()->create(['status' => 'new', 'replied_at' => null, 'replied_by' => null]);
        $this->get(route('admin.contact-messages.show', $message))->assertOk();
        $this->assertSame('read', $message->fresh()->status);
        $this->patch(route('admin.contact-messages.update', $message), ['status' => 'replied']);
        $this->assertSame($this->admin->id, $message->fresh()->replied_by);

        $subscriber = NewsletterSubscriber::factory()->create(['status' => 'active']);
        $this->patch(route('admin.newsletter-subscribers.update', $subscriber));
        $this->assertSame('unsubscribed', $subscriber->fresh()->status);
    }

    public function test_settings_change_the_store_and_sensitive_ones_need_a_super_admin(): void
    {
        $this->put(route('admin.settings.update'), $this->settingsData(['store_logo' => UploadedFile::fake()->image('logo.png', 100, 100), 'tax_enabled' => 1, 'tax_rate' => '20', 'store_maintenance_mode' => 1]))->assertSessionHasNoErrors();

        $settings = app(SettingsService::class);
        $this->assertSame('Naya Bazaar', $settings->get('store_name'));
        $this->assertSame(250000, $settings->integer('free_shipping_threshold'));
        $this->assertFalse($settings->boolean('store_maintenance_mode'));
        $this->assertFalse($settings->boolean('tax_enabled'));
        $this->get('/')->assertSee('Naya Bazaar')->assertSee('Free delivery this week')->assertSee('storage/branding/');

        $this->actingAs(User::factory()->superAdmin()->create())->put(route('admin.settings.update'), $this->settingsData(['tax_enabled' => 1, 'tax_rate' => '13.5', 'reservation_ttl_minutes' => 45, 'store_maintenance_mode' => 0]))->assertSessionHasNoErrors();
        $this->assertSame([1350, 45], [$settings->integer('tax_rate_bps'), $settings->integer('reservation_ttl_minutes')]);
        $this->assertNotNull($settings->get('store_logo'), 'Saving without a new logo keeps the current one.');
        $this->assertContains('tax_rate_bps', ActivityLog::where('action', 'settings.updated')->latest('id')->first()->properties['changed']);
    }

    public function test_super_admin_manages_administrators_but_cannot_lock_everyone_out(): void
    {
        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super);
        $this->post(route('admin.administrators.store'), ['name' => 'Ops', 'email' => 'ops@example.com', 'role' => 'admin', 'password' => 'S3cure-pass-word', 'password_confirmation' => 'S3cure-pass-word', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'ops@example.com')->sole()->isAdmin());

        $this->put(route('admin.administrators.update', $super), ['name' => $super->name, 'email' => $super->email, 'role' => 'admin', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->delete(route('admin.administrators.destroy', $super))->assertSessionHasErrors('role');
        $this->assertTrue($super->fresh()->isSuperAdmin() && $super->fresh()->is_active);
    }

    public function test_announcement_reaches_customers_who_accept_promotions(): void
    {
        [$willing, $optedOut] = User::factory()->customer()->count(2)->create()->all();
        $optedOut->preference()->update(['promotions' => false]);

        $this->post(route('admin.announcements.store'), ['audience' => 'customers', 'title' => 'Tihar hours', 'message' => 'We close early.', 'action_url' => '//evil.test'])->assertSessionHasErrors('action_url');
        $this->post(route('admin.announcements.store'), ['audience' => 'customers', 'title' => 'Tihar hours', 'message' => 'We close early.', 'action_url' => '/shop'])->assertSessionHas('success');

        $this->assertSame([1, 0], [$willing->notifications()->count(), $optedOut->notifications()->count()]);
    }

    private function settingsData(array $changes = []): array
    {
        return [
            'store_name' => 'Naya Bazaar', 'store_email' => 'help@example.com', 'store_phone' => '01-5970123', 'store_address' => 'Kathmandu', 'announcement_text' => 'Free delivery this week',
            'free_shipping_threshold' => '2500', 'return_window_days' => 7, 'low_stock_threshold' => 5,
            'alert_new_orders' => 1, 'alert_payments' => 1, 'alert_registrations' => 0, 'alert_low_stock' => 1, 'alert_reviews' => 1, ...$changes,
        ];
    }
}
