<?php

namespace App\Http\Requests\Admin;

class SettingsRequest extends AdminRequest
{
    protected array $moneyFields = ['free_shipping_threshold'];

    protected array $fileFields = ['store_logo', 'store_favicon'];

    /** Only a Super Admin may change these. @var list<string> */
    public const SENSITIVE = ['tax_enabled', 'tax_rate', 'reservation_ttl_minutes', 'store_maintenance_mode'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'store_name' => ['required', 'string', 'max:80'],
            'store_tagline' => ['nullable', 'string', 'max:160'],
            'announcement_text' => ['nullable', 'string', 'max:160'],
            'store_email' => ['required', 'email', 'max:190'],
            'store_phone' => ['required', 'string', 'max:30'],
            'store_address' => ['required', 'string', 'max:190'],
            'store_logo' => $this->imageRules(),
            'store_favicon' => $this->imageRules(),
            'facebook_url' => ['nullable', 'url:http,https', 'max:190'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:190'],
            'tiktok_url' => ['nullable', 'url:http,https', 'max:190'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:190'],
            'store_meta_description' => ['nullable', 'string', 'max:170'],
            'free_shipping_threshold' => $this->moneyRules(true),
            'return_window_days' => ['required', 'integer', 'between:1,60'],
            'low_stock_threshold' => ['required', 'integer', 'between:0,1000'],
            'alert_new_orders' => ['required', 'boolean'],
            'alert_payments' => ['required', 'boolean'],
            'alert_registrations' => ['required', 'boolean'],
            'alert_low_stock' => ['required', 'boolean'],
            'alert_reviews' => ['required', 'boolean'],
        ];

        if ($this->user()->can('manage-sensitive-settings')) {
            $rules += [
                'tax_enabled' => ['required', 'boolean'],
                'tax_rate' => ['required', 'numeric', 'regex:/^\d{1,2}(\.\d{1,2})?$/'],
                'reservation_ttl_minutes' => ['required', 'integer', 'between:10,1440'],
                'store_maintenance_mode' => ['required', 'boolean'],
            ];
        }

        return $rules;
    }
}
