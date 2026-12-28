<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'order_updates',
        'payment_updates',
        'product_alerts',
        'promotions',
        'newsletter',
        'email_notifications',
        'in_app_notifications',
    ];

    protected function casts(): array
    {
        return [
            'order_updates' => 'boolean',
            'payment_updates' => 'boolean',
            'product_alerts' => 'boolean',
            'promotions' => 'boolean',
            'newsletter' => 'boolean',
            'email_notifications' => 'boolean',
            'in_app_notifications' => 'boolean',
        ];
    }

    public static function defaults(): array
    {
        return [
            'order_updates' => true,
            'payment_updates' => true,
            'product_alerts' => true,
            'promotions' => true,
            'newsletter' => true,
            'email_notifications' => true,
            'in_app_notifications' => true,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mandatory security and payment notifications bypass all opt-out toggles.
     */
    public function allowsDatabase(string $category, bool $mandatory): bool
    {
        if ($mandatory || $category === 'security') {
            return true;
        }

        if (! $this->in_app_notifications) {
            return false;
        }

        return match ($category) {
            'order' => $this->order_updates,
            'payment' => $this->payment_updates,
            'marketing', 'newsletter' => $this->promotions,
            'product' => $this->product_alerts,
            default => true,
        };
    }

    public function allowsMail(string $category, bool $mandatory): bool
    {
        if ($mandatory || $category === 'security') {
            return true;
        }

        if (! $this->email_notifications) {
            return false;
        }

        return match ($category) {
            'order' => $this->order_updates,
            'payment' => $this->payment_updates,
            'marketing', 'newsletter' => $this->promotions && $this->newsletter,
            'product' => $this->product_alerts,
            default => true,
        };
    }
}
