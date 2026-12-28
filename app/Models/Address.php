<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;

    /**
     * Official constitutional provinces of Nepal. District, municipality, and
     * street fields are free-text to avoid incomplete hardcoded location datasets.
     *
     * @var array<int, string>
     */
    public const PROVINCES = [
        'Koshi',
        'Madhesh',
        'Bagmati',
        'Gandaki',
        'Lumbini',
        'Karnali',
        'Sudurpashchim',
    ];

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'label',
        'full_name',
        'phone',
        'province',
        'district',
        'municipality',
        'ward_number',
        'street',
        'landmark',
        'postal_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toSnapshot(): array
    {
        return [
            'label' => $this->label,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'province' => $this->province,
            'district' => $this->district,
            'municipality' => $this->municipality,
            'ward_number' => $this->ward_number,
            'street' => $this->street,
            'landmark' => $this->landmark,
            'postal_code' => $this->postal_code,
        ];
    }

    public function formatted(): string
    {
        $parts = array_filter([
            $this->street,
            'Ward '.$this->ward_number,
            $this->municipality,
            $this->district,
            $this->province,
        ], fn ($v) => filled($v));

        return implode(', ', $parts);
    }
}
