<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'user_id',
        'action',
        'auditable_type',
        'auditable_id',
        'description',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an immutable audit trail entry with sensitive keys stripped.
     */
    public static function record(string $action, ?Model $subject = null, string $description = '', array $properties = [], ?int $userId = null): self
    {
        $clean = self::sanitizeProperties($properties);

        return static::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => $clean !== [] ? $clean : null,
            'ip_address' => app()->runningInConsole() ? null : request()?->ip(),
            'user_agent' => app()->runningInConsole() ? null : substr((string) request()?->userAgent(), 0, 500),
        ]);
    }

    private static function sanitizeProperties(array $properties): array
    {
        $clean = [];
        foreach ($properties as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (str_contains($lowerKey, 'secret') || str_contains($lowerKey, 'password') || str_contains($lowerKey, 'token') && $key !== 'request_token' || $lowerKey === 'authorization') {
                $clean[$key] = '[redacted]';

                continue;
            }

            $clean[$key] = is_array($value) ? self::sanitizeProperties($value) : $value;
        }

        return $clean;
    }
}
