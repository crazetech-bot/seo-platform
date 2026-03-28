<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorKeywordGap extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword',
        'they_rank',
        'we_rank',
        'volume',
        'difficulty',
        'opportunity_score',
    ];

    protected $casts = [
        'they_rank' => 'integer',
        'we_rank' => 'integer',
        'volume' => 'integer',
        'difficulty' => 'decimal:2',
        'opportunity_score' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(CompetitorProject::class, 'project_id');
    }

    public function getGapType(): string
    {
        if ($this->we_rank === null || $this->we_rank === 0) {
            return 'missing';
        }
        if ($this->they_rank < $this->we_rank) {
            return 'behind';
        }
        return 'ahead';
    }

    public function getGapColor(): string
    {
        return match ($this->getGapType()) {
            'missing' => 'text-red-600',
            'behind' => 'text-amber-600',
            'ahead' => 'text-emerald-600',
        };
    }

    public function getTier(): string
    {
        if ($this->opportunity_score >= 70) return 'quick_win';
        if ($this->opportunity_score >= 40) return 'strategic';
        return 'long_term';
    }
}
