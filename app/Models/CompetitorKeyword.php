<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorKeyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitor_id',
        'keyword',
        'position',
        'search_volume',
        'keyword_difficulty',
        'cpc',
        'intent_type',
        'url',
        'checked_at',
    ];

    protected $casts = [
        'position' => 'integer',
        'search_volume' => 'integer',
        'keyword_difficulty' => 'decimal:2',
        'cpc' => 'decimal:2',
        'checked_at' => 'datetime',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }

    public function getPositionColor(): string
    {
        return match (true) {
            $this->position === null => 'text-gray-400',
            $this->position <= 3 => 'text-emerald-600',
            $this->position <= 10 => 'text-blue-600',
            $this->position <= 20 => 'text-amber-600',
            default => 'text-red-500',
        };
    }

    public function getIntentBadge(): array
    {
        return match ($this->intent_type) {
            'informational' => ['bg-blue-100 text-blue-700', 'Info'],
            'navigational' => ['bg-gray-100 text-gray-700', 'Nav'],
            'commercial' => ['bg-amber-100 text-amber-700', 'Commercial'],
            'transactional' => ['bg-emerald-100 text-emerald-700', 'Transactional'],
            default => ['bg-gray-100 text-gray-500', 'Unknown'],
        };
    }
}
