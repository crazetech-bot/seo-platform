<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword',
        'search_volume',
        'difficulty_score',
        'cpc',
        'competition',
        'intent_type',
        'serp_features',
        'confidence_level',
        'page_url',
        'avg_position',
        'total_clicks',
        'total_impressions',
        'avg_ctr',
        'status',
        'priority_score',
        'topic_cluster',
    ];

    protected $casts = [
        'avg_position' => 'decimal:2',
        'avg_ctr' => 'decimal:4',
        'difficulty_score' => 'decimal:2',
        'cpc' => 'decimal:2',
        'serp_features' => 'array',
        'search_volume' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function searchPerformance(): HasMany
    {
        return $this->hasMany(SearchPerformance::class);
    }

    public function opportunity(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(KeywordOpportunity::class);
    }

    /**
     * Get the intent badge color for display.
     */
    public function getIntentColor(): string
    {
        return match ($this->intent_type) {
            'informational' => 'bg-blue-100 text-blue-700',
            'navigational' => 'bg-gray-100 text-gray-700',
            'commercial' => 'bg-amber-100 text-amber-700',
            'transactional' => 'bg-emerald-100 text-emerald-700',
            default => 'bg-gray-100 text-gray-500',
        };
    }

    /**
     * Calculate priority score based on position, impressions, and CTR.
     * Higher score = bigger opportunity.
     */
    public function calculatePriorityScore(): int
    {
        $positionScore = 0;
        $impressionScore = 0;
        $ctrScore = 0;

        // Position scoring: positions 4-20 are the sweet spot (quick wins)
        if ($this->avg_position >= 4 && $this->avg_position <= 10) {
            $positionScore = 40; // page 1, not top 3 — biggest opportunity
        } elseif ($this->avg_position > 10 && $this->avg_position <= 20) {
            $positionScore = 30; // page 2 — good potential
        } elseif ($this->avg_position > 20 && $this->avg_position <= 50) {
            $positionScore = 15; // page 3-5 — longer effort
        } elseif ($this->avg_position < 4) {
            $positionScore = 10; // already top 3 — maintain
        } else {
            $positionScore = 5; // very far — low priority
        }

        // Impression scoring: more impressions = more potential traffic
        if ($this->total_impressions > 10000) {
            $impressionScore = 35;
        } elseif ($this->total_impressions > 1000) {
            $impressionScore = 25;
        } elseif ($this->total_impressions > 100) {
            $impressionScore = 15;
        } else {
            $impressionScore = 5;
        }

        // CTR scoring: low CTR with good position = title/description needs work
        if ($this->avg_ctr < 0.02 && $this->avg_position < 10) {
            $ctrScore = 25; // low CTR on page 1 = optimize snippet
        } elseif ($this->avg_ctr < 0.05) {
            $ctrScore = 15;
        } else {
            $ctrScore = 10;
        }

        $this->priority_score = min(100, $positionScore + $impressionScore + $ctrScore);
        return $this->priority_score;
    }

    public function scopeDiscovered($query)
    {
        return $query->where('status', 'discovered');
    }

    public function scopeSelected($query)
    {
        return $query->where('status', 'selected');
    }

    public function scopeQuickWins($query)
    {
        return $query->whereBetween('avg_position', [4, 20])
            ->where('total_impressions', '>', 100)
            ->orderByDesc('priority_score');
    }
}
