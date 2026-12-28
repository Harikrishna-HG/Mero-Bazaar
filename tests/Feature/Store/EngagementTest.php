<?php

namespace Tests\Feature\Store;

use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\StoreNotification;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_saves_the_message_and_alerts_administrators(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('contact.store'), $this->message())->assertSessionHas('success');

        $this->assertSame('Where is my parcel?', ContactMessage::sole()->subject);
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_contact_form_drops_bots_and_validates(): void
    {
        $this->post(route('contact.store'), [...$this->message(), 'website' => 'https://spam.test']);
        $this->post(route('contact.store'), ['email' => 'nope'])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_newsletter_subscription_is_unique_and_unsubscribing_needs_the_token(): void
    {
        $this->post(route('newsletter.subscribe'), ['email' => 'asha@example.com']);
        $this->post(route('newsletter.subscribe'), ['email' => 'ASHA@example.com']);
        $subscriber = NewsletterSubscriber::sole();

        $this->post(route('newsletter.unsubscribe.confirm', 'guess'));
        $this->assertSame('active', $subscriber->fresh()->status);
        $this->get($subscriber->unsubscribeUrl())->assertOk();
        $this->assertSame('active', $subscriber->fresh()->status, 'Opening the link must not unsubscribe by itself.');
        $this->post(route('newsletter.unsubscribe.confirm', $subscriber->token));
        $this->assertSame('unsubscribed', $subscriber->fresh()->status);
    }

    public function test_notifications_can_be_listed_read_and_deleted_by_their_owner_only(): void
    {
        [$user, $stranger] = User::factory()->customer()->count(2)->create()->all();
        $user->notify(new StoreNotification('Parcel sent', 'Your parcel left the warehouse.', '/account/orders', 'View', 'order'));
        $notification = $user->notifications()->sole();

        $this->actingAs($stranger);
        $this->post("/notifications/{$notification->id}/read")->assertNotFound();
        $this->delete("/notifications/{$notification->id}")->assertNotFound();
        $this->getJson(route('notifications.unread-count'))->assertJson(['unread_count' => 0]);

        $this->actingAs($user);
        $this->getJson(route('notifications.unread-count'))->assertJson(['unread_count' => 1]);
        $this->get(route('notifications.index'))->assertSee('Parcel sent');
        $this->post("/notifications/{$notification->id}/read")->assertRedirect('/account/orders');
        $this->assertNotNull($notification->fresh()->read_at);
        $this->delete("/notifications/{$notification->id}");
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_preferences_switch_off_optional_notifications_but_not_mandatory_ones(): void
    {
        $user = User::factory()->customer()->create();
        $this->actingAs($user)->put(route('notifications.preferences.update'), ['in_app_notifications' => 0, 'promotions' => 0])->assertSessionHasNoErrors();

        $user->refresh()->notify(new StoreNotification('Sale', 'Everything must go.', category: 'marketing'));
        $user->notify(new StoreNotification('Payment', 'Payment received.', category: 'payment', mandatory: true));

        $this->assertSame(['Payment'], $user->notifications()->get()->pluck('data.title')->all());
    }

    public function test_registration_alert_follows_the_store_setting(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $register = fn (string $email) => $this->post('/register', ['name' => 'Asha', 'email' => $email, 'password' => 'S3cure-pass-word', 'password_confirmation' => 'S3cure-pass-word']);

        $register('one@example.com');
        Notification::assertSentToTimes($admin, StoreNotification::class, 1);
        $this->post('/logout');
        app(SettingsService::class)->set('alert_registrations', false, 'boolean');
        $register('two@example.com');

        $this->assertDatabaseHas('users', ['email' => 'two@example.com']);
        Notification::assertSentToTimes($admin, StoreNotification::class, 1);
    }

    private function message(): array
    {
        return ['name' => 'Asha Rai', 'email' => 'asha@example.com', 'subject' => 'Where is my parcel?', 'message' => 'I ordered last week and have no update yet.', 'website' => ''];
    }
}
