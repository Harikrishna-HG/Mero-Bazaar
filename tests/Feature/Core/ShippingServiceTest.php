<?php

namespace Tests\Feature\Core;

use App\Models\ShippingZone;
use App\Services\SettingsService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    use CoreTestHelpers;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        settings()->forget();
        parent::tearDown();
    }

    public function test_quotes_use_base_rate_and_ascii_estimate_label(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 15000, 'estimated_days_min' => 2, 'estimated_days_max' => 4]);
        $quotes = app(ShippingService::class)->quotesFor('Bagmati', 'Kathmandu', 10000);

        $this->assertCount(1, $quotes);
        $quote = $quotes->first();
        $this->assertSame($method->id, $quote['shipping_method_id']);
        $this->assertNull($quote['shipping_zone_id']);
        $this->assertSame(15000, $quote['amount']);
        $this->assertFalse($quote['is_free']);
        $this->assertSame('2-4 business days', $quote['estimate_label']);
        $this->assertSame('2-4 business days', $quote['estimate_label'], 'ASCII hyphen, no en-dash or other control characters');
        $this->assertMatchesRegularExpression('/^[\x20-\x7E]+$/', $quote['estimate_label']);
    }

    public function test_zone_specificity_scoring_district_beats_province_beats_nationwide(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 50000]);
        $this->makeShippingZone($method, ['name' => 'Nationwide', 'rate' => 40000]);
        $this->makeShippingZone($method, ['name' => 'Bagmati', 'province' => 'Bagmati', 'rate' => 30000]);
        $this->makeShippingZone($method, ['name' => 'Kathmandu', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'rate' => 20000]);

        $quote = app(ShippingService::class)->quoteForMethod($method->id, 'Bagmati', 'Kathmandu');
        $this->assertSame(20000, $quote['amount']);
        $this->assertSame('Kathmandu', $quote['shipping_zone_id'] ? ShippingZone::find($quote['shipping_zone_id'])->name : null);

        $provinceQuote = app(ShippingService::class)->quoteForMethod($method->id, 'Bagmati', 'Bhaktapur');
        $this->assertSame(30000, $provinceQuote['amount']);

        $nationwideQuote = app(ShippingService::class)->quoteForMethod($method->id, 'Koshi', 'Morang');
        $this->assertSame(40000, $nationwideQuote['amount']);
    }

    public function test_zone_restricted_method_is_unavailable_outside_its_zones(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $this->makeShippingZone($method, ['name' => 'Kathmandu Only', 'province' => 'Bagmati', 'district' => 'Kathmandu', 'rate' => 12000]);

        $service = app(ShippingService::class);
        $this->assertSame(12000, $service->quoteForMethod($method->id, 'Bagmati', 'Kathmandu')['amount']);
        $this->assertNull($service->quoteForMethod($method->id, 'Koshi', 'Morang'));
        $this->assertNull($service->quoteForMethod($method->id, 'Bagmati', null), 'District-scoped zone requires district');
        $this->assertTrue($service->quotesFor('Koshi', 'Morang')->isEmpty());
    }

    public function test_inactive_methods_and_zones_are_ignored(): void
    {
        $active = $this->makeShippingMethod(['base_rate' => 10000, 'sort_order' => 1]);
        $this->makeShippingMethod(['base_rate' => 5000, 'is_active' => false, 'sort_order' => 0]);
        $this->makeShippingZone($active, ['name' => 'Disabled', 'rate' => 100, 'is_active' => false]);

        $quotes = app(ShippingService::class)->quotesFor('Bagmati', 'Kathmandu');
        $this->assertCount(1, $quotes);
        $this->assertSame(10000, $quotes->first()['amount']);
        $this->assertSame($active->id, $quotes->first()['shipping_method_id']);
    }

    public function test_free_shipping_threshold_and_zero_rate_produce_free_quote(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        settings()->set('free_shipping_threshold', 100000, 'integer');
        app(SettingsService::class)->forget();

        $service = app(ShippingService::class);
        $below = $service->quoteForMethod($method->id, 'Bagmati', 'Kathmandu', 99999);
        $this->assertSame(10000, $below['amount']);
        $this->assertFalse($below['is_free']);

        $above = $service->quoteForMethod($method->id, 'Bagmati', 'Kathmandu', 100000);
        $this->assertSame(0, $above['amount']);
        $this->assertTrue($above['is_free']);

        $freeZone = $this->makeShippingMethod(['base_rate' => 20000]);
        $this->makeShippingZone($freeZone, ['name' => 'Free Local', 'province' => 'Bagmati', 'rate' => 0]);
        $this->assertTrue($service->quoteForMethod($freeZone->id, 'Bagmati', 'Kathmandu', 0)['is_free']);
    }

    public function test_province_and_district_matching_is_case_and_whitespace_insensitive(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 10000]);
        $this->makeShippingZone($method, [
            'name' => 'Kathmandu',
            'province' => 'bagmati',
            'district' => ' kathmandu ',
            'rate' => 7500,
        ]);

        $quote = app(ShippingService::class)->quoteForMethod($method->id, ' Bagmati ', 'KATHMANDU');
        $this->assertSame(7500, $quote['amount']);
    }

    public function test_quotes_are_sorted_by_amount_then_method_id(): void
    {
        $expensive = $this->makeShippingMethod(['base_rate' => 30000, 'sort_order' => 1]);
        $cheap = $this->makeShippingMethod(['base_rate' => 5000, 'sort_order' => 5]);
        $middle = $this->makeShippingMethod(['base_rate' => 10000, 'sort_order' => 2]);

        $quotes = app(ShippingService::class)->quotesFor('Bagmati', 'Kathmandu');
        $this->assertSame(
            [$cheap->id, $middle->id, $expensive->id],
            $quotes->pluck('shipping_method_id')->all(),
        );
    }

    public function test_zone_overrides_estimated_days(): void
    {
        $method = $this->makeShippingMethod(['base_rate' => 10000, 'estimated_days_min' => 2, 'estimated_days_max' => 5]);
        $this->makeShippingZone($method, [
            'name' => 'Valley Express',
            'province' => 'Bagmati',
            'rate' => 12000,
            'estimated_days_min' => 1,
            'estimated_days_max' => 1,
        ]);

        $quote = app(ShippingService::class)->quoteForMethod($method->id, 'Bagmati', 'Lalitpur');
        $this->assertSame(1, $quote['estimated_days_min']);
        $this->assertSame(1, $quote['estimated_days_max']);
        $this->assertSame('1 business day(s)', $quote['estimate_label']);
    }
}
