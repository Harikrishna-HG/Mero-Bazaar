<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentGateway extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'description',
        'is_enabled',
        'is_sandbox',
        'is_default',
        'display_order',
        'merchant_id',
        'public_key',
        'secret_key',
        'extra_config',
        'last_updated_by',
    ];

    /** @var array<int, string> */
    protected $hidden = [
        'secret_key',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'is_sandbox' => 'boolean',
            'is_default' => 'boolean',
            'display_order' => 'integer',
            'secret_key' => 'encrypted',
            'extra_config' => 'array',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    public function hasSecret(): bool
    {
        $raw = $this->getRawOriginal('secret_key');

        return is_string($raw) && $raw !== '';
    }

    public function maskedSecret(): string
    {
        return $this->hasSecret() ? '************' : '';
    }

    public function modeLabel(): string
    {
        return $this->is_sandbox ? 'Sandbox / Test' : 'Live / Production';
    }
}
