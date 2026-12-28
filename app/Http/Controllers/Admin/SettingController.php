<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    use StoresImages;

    public function __construct(private SettingsService $settings) {}

    public function index(): View
    {
        return view('admin.settings.index', ['values' => $this->settings->all()]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        $values = $request->payload();
        foreach (['store_logo', 'store_favicon'] as $image) {
            $values[$image] = $this->storeImage($request, $image, 'branding', $this->settings->get($image));
        }
        if (isset($values['tax_rate'])) {
            // The rate is stored in basis points (13% = 1300) so tax never uses floating point.
            $values['tax_rate_bps'] = (int) round((float) $values['tax_rate'] * 100);
            unset($values['tax_rate']);
        }

        $before = $this->settings->all();
        foreach ($values as $key => $value) {
            [$type, $group] = $this->describe($key);
            $this->settings->set($key, $value, $type, $group, true, $request->user()->id);
        }
        $changed = array_keys(array_filter($values, fn ($value, $key): bool => (string) $value !== (string) ($before[$key] ?? ''), ARRAY_FILTER_USE_BOTH));
        log_activity('settings.updated', null, 'Store settings updated', ['changed' => $changed]);

        return back()->with('success', 'Settings saved.');
    }

    /**
     * @return array{0: string, 1: string} value type and settings group
     */
    private function describe(string $key): array
    {
        return match (true) {
            str_starts_with($key, 'alert_') => ['boolean', 'notifications'],
            $key === 'tax_enabled' => ['boolean', 'commerce'],
            $key === 'store_maintenance_mode' => ['boolean', 'general'],
            in_array($key, ['tax_rate_bps', 'free_shipping_threshold', 'return_window_days', 'reservation_ttl_minutes', 'low_stock_threshold'], true) => ['integer', 'commerce'],
            default => ['string', 'general'],
        };
    }
}
