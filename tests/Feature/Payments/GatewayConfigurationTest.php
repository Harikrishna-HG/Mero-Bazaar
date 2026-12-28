<?php

namespace Tests\Feature\Payments;

use App\Models\ActivityLog;
use App\Models\PaymentGateway;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GatewayConfigurationTest extends PaymentTestCase
{
    public function test_secret_is_encrypted_at_rest_and_never_shown_or_logged(): void
    {
        $gateway = PaymentGateway::factory()->esewa()->create();
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->put(route('admin.payment-gateways.update', $gateway), [
            'is_enabled' => 1, 'is_sandbox' => 1, 'merchant_id' => 'UNITTEST', 'secret_key' => self::SECRET,
        ])->assertSessionHasNoErrors();

        $this->assertSame(self::SECRET, $gateway->fresh()->secret_key);
        $this->assertStringNotContainsString(self::SECRET, (string) DB::table('payment_gateways')->where('id', $gateway->id)->value('secret_key'));
        foreach (['index', 'show', 'edit'] as $page) {
            $this->get(route('admin.payment-gateways.'.$page, $gateway))->assertOk()->assertDontSee(self::SECRET);
        }
        $log = ActivityLog::where('action', 'payment_gateway.updated')->sole();
        $this->assertStringNotContainsString(self::SECRET, json_encode($log->toArray()));
        $this->assertSame('esewa', $log->properties['code']);
    }

    public function test_blank_secret_keeps_the_stored_one(): void
    {
        $gateway = $this->enableGateway('esewa');

        $this->actingAs(User::factory()->superAdmin()->create())->put(route('admin.payment-gateways.update', $gateway), [
            'is_enabled' => 1, 'is_sandbox' => 1, 'merchant_id' => 'CHANGED', 'secret_key' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(self::SECRET, $gateway->fresh()->secret_key);
        $this->assertSame('CHANGED', $gateway->fresh()->merchant_id);
    }

    public function test_gateway_cannot_be_enabled_without_credentials(): void
    {
        $gateway = PaymentGateway::factory()->khalti()->create(['is_enabled' => false]);
        $gateway->forceFill(['secret_key' => null])->save();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->put(route('admin.payment-gateways.update', $gateway), ['is_enabled' => 1, 'is_sandbox' => 1])
            ->assertSessionHasErrors('is_enabled');

        $this->assertFalse($gateway->fresh()->is_enabled);
    }

    public function test_regular_admin_cannot_change_a_gateway(): void
    {
        $gateway = $this->enableGateway('esewa');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.payment-gateways.update', $gateway), ['is_enabled' => 0])->assertForbidden();

        $this->assertTrue($gateway->fresh()->is_enabled);
    }

    public function test_disabled_gateway_is_not_offered_or_accepted(): void
    {
        $gateway = $this->enableGateway('khalti');
        $order = $this->unpaidOrder($gateway);
        $gateway->forceFill(['is_enabled' => false])->save();

        $this->actingAs($this->customer)->post(route('payment.initiate', $order->order_number), ['payment_method' => 'khalti'])
            ->assertSessionHasErrors('payment_method');
    }
}
