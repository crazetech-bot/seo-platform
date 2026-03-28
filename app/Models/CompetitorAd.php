<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorAd extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitor_id',
        'ad_type',
        'headline',
        'description',
        'display_url',
        'destination_url',
        'keywords',
        'first_seen',
        'last_seen',
    ];

    protected $casts = [
        'keywords' => 'array',
        'first_seen' => 'date',
        'last_seen' => 'date',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }

    public function isActive(): bool
    {
        return $this->last_seen && $this->last_seen->isAfter(now()->subDays(30));
    }

    public function getAdTypeBadge(): array
    {
        return match ($this->ad_type) {
            'search' => ['bg-blue-100 text-blue-700', 'Search'],
            'display' => ['bg-purple-100 text-purple-700', 'Display'],
            'shopping' => ['bg-emerald-100 text-emerald-700', 'Shopping'],
            default => ['bg-gray-100 text-gray-600', ucfirst($this->ad_type)],
        };
    }
}
