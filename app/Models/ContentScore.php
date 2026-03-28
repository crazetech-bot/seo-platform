<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_page_id',
        'score_type',
        'score',
        'issues',
        'suggestions',
        'scored_at',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'issues' => 'array',
        'suggestions' => 'array',
        'scored_at' => 'datetime',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * Get score type label.
     */
    public function getTypeLabel(): string
    {
        return match ($this->score_type) {
            'seo' => 'SEO Score',
            'readability' => 'Readability',
            'ai_visibility' => 'AI Visibility',
            'engagement' => 'Engagement',
            'content_gap' => 'Content Coverage',
            default => ucfirst($this->score_type),
        };
    }
}
