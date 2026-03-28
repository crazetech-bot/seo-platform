<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKeywordCache extends Model
{
    protected $table = 'ai_keyword_cache';

    protected $fillable = [
        'cache_key',
        'type',
        'response',
        'expires_at',
    ];

    protected $casts = [
        'response' => 'array',
        'expires_at' => 'datetime',
    ];

    /**
     * Check if the cached response has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Get a cached AI response by key. Returns null if expired or not found.
     */
    public static function getCached(string $key): ?array
    {
        $entry = static::where('cache_key', $key)
            ->where('expires_at', '>', now())
            ->first();

        return $entry?->response;
    }

    /**
     * Store an AI response in cache with TTL in days.
     */
    public static function store(string $key, string $type, array $response, int $ttlDays = 30): static
    {
        return static::updateOrCreate(
            ['cache_key' => $key],
            [
                'type' => $type,
                'response' => $response,
                'expires_at' => now()->addDays($ttlDays),
            ]
        );
    }
}
