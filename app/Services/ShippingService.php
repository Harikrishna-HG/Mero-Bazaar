<?php

namespace App\Services;

use App\Models\ShippingMethod;
use Illuminate\Support\Collection;

class ShippingService
{
    /**
     * Return available shipping method quotes for the destination.
     *
     * @return Collection<int, array{shipping_method_id: int, shipping_zone_id: ?int, code: string, name: string, description: ?string, amount: int, is_free: bool, estimated_days_min: int, estimated_days_max: int, estimate_label: string}>
     */
    public function quotesFor(string $province, ?string $district = null, int $subtotalPaisa = 0): Collection
    {
        $province = trim($province);
        $district = $district !== null ? trim($district) : null;

        $methods = ShippingMethod::active()
            ->with(['activeZones' => fn ($q) => $q->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $quotes = collect();
        foreach ($methods as $method) {
            $quote = $this->buildQuote($method, $province, $district ?: null, $subtotalPaisa);
            if ($quote !== null) {
                $quotes->push($quote);
            }
        }

        return $quotes->sortBy([
            ['amount', 'asc'],
            ['shipping_method_id', 'asc'],
        ])->values();
    }

    public function quoteForMethod(int $methodId, string $province, ?string $district = null, int $subtotalPaisa = 0): ?array
    {
        $method = ShippingMethod::active()->with('activeZones')->whereKey($methodId)->first();
        if (! $method) {
            return null;
        }

        return $this->buildQuote($method, trim($province), $district ? trim($district) : null, $subtotalPaisa);
    }

    private function buildQuote(ShippingMethod $method, string $province, ?string $district, int $subtotalPaisa): ?array
    {
        $zones = $method->relationLoaded('activeZones')
            ? $method->activeZones
            : $method->activeZones()->get();

        $matchedZone = null;
        $bestScore = 0;

        if ($zones->isNotEmpty()) {
            foreach ($zones as $zone) {
                if (! $zone->is_active) {
                    continue;
                }

                $zoneProvince = $zone->province !== null && $zone->province !== '' ? trim($zone->province) : null;
                $zoneDistrict = $zone->district !== null && $zone->district !== '' ? trim($zone->district) : null;

                if ($zoneProvince !== null && mb_strtolower($zoneProvince) !== mb_strtolower($province)) {
                    continue;
                }

                if ($zoneDistrict !== null) {
                    if ($district === null || $district === '' || mb_strtolower($zoneDistrict) !== mb_strtolower($district)) {
                        continue;
                    }
                    // District match implies its province also matches (or zone province is null).
                    $score = 4;
                } elseif ($zoneProvince !== null) {
                    $score = 2;
                } else {
                    $score = 1;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $matchedZone = $zone;
                }
            }

            // Method restricted to specific zones only: if no zone matched, method unavailable here.
            if (! $matchedZone) {
                return null;
            }
        }

        $amount = $matchedZone ? (int) $matchedZone->rate : (int) $method->base_rate;
        $threshold = $matchedZone?->free_shipping_threshold ?? settings()->integer('free_shipping_threshold', 500000);

        $isFree = false;
        if ($amount === 0 || ($threshold !== null && $threshold > 0 && $subtotalPaisa >= $threshold)) {
            $amount = 0;
            $isFree = true;
        }

        $daysMin = (int) ($matchedZone?->estimated_days_min ?? $method->estimated_days_min);
        $daysMax = (int) ($matchedZone?->estimated_days_max ?? $method->estimated_days_max);
        $label = $daysMin === $daysMax ? $daysMin.' business day(s)' : $daysMin.'-'.$daysMax.' business days';

        return [
            'shipping_method_id' => (int) $method->id,
            'shipping_zone_id' => $matchedZone?->id,
            'code' => (string) $method->code,
            'name' => (string) $method->name,
            'description' => $method->description,
            'amount' => $amount,
            'is_free' => $isFree,
            'estimated_days_min' => $daysMin,
            'estimated_days_max' => $daysMax,
            'estimate_label' => $label,
        ];
    }
}
