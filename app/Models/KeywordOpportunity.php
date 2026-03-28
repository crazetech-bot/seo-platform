<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeywordOpportunity extends Model
{
    protected $fillable = [
        'project_id',
        'keyword_id',
        'opportunity_score',
        'traffic_potential',
        'difficulty',
        'intent',
        'status',
        'tier',
        'notes',
        'ai_recommendation',
    ];

    protected $casts = [
        'opportunity_score' => 'decimal:2',
        'traffic_potential' => 'integer',
        'difficulty' => 'decimal:2',
        'ai_recommendation' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }

    /**
     * Get the tier badge color.
     */
    public function getTierColor(): string
    {
        return match ($this->tier) {
            'quick_win' => 'bg-emerald-100 text-emerald-700',
            'strategic' => 'bg-amber-100 text-amber-700',
            'long_term' => 'bg-blue-100 text-blue-700',
            default => 'bg-gray-100 text-gray-500',
        };
    }

    /**
     * Get human-readable tier label.
     */
    public function getTierLabel(): string
    {
        return match ($this->tier) {
            'quick_win' => 'Quick Win',
            'strategic' => 'Strategic Target',
            'long_term' => 'Long-term Play',
            default => 'Skip for Now',
        };
    }

    public function scopeQuickWins($query)
    {
        return $query->where('tier', 'quick_win')->orderByDesc('opportunity_score');
    }

    public function scopeStrategic($query)
    {
        return $query->where('tier', 'strategic')->orderByDesc('opportunity_score');
    }

    public function scopeLongTerm($query)
    {
        return $query->where('tier', 'long_term')->orderByDesc('opportunity_score');
    }
}
