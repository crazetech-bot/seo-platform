<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ContentPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'url',
        'title',
        'meta_description',
        'raw_content',
        'word_count',
        'readability_score',
        'seo_score',
        'ai_score',
        'overall_score',
        'last_crawled_at',
        'last_analyzed_at',
    ];

    protected $casts = [
        'word_count' => 'integer',
        'readability_score' => 'decimal:2',
        'seo_score' => 'decimal:2',
        'ai_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
        'last_crawled_at' => 'datetime',
        'last_analyzed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentProject::class, 'project_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(ContentScore::class, 'content_page_id');
    }

    public function gaps(): HasMany
    {
        return $this->hasMany(ContentGap::class, 'content_page_id');
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(ContentSuggestion::class, 'content_page_id');
    }

    public function readability(): HasOne
    {
        return $this->hasOne(ContentReadability::class, 'content_page_id');
    }

    /**
     * Get score color based on overall score.
     */
    public function getScoreColor(): string
    {
        if ($this->overall_score >= 80) return 'text-emerald-700 bg-emerald-100';
        if ($this->overall_score >= 50) return 'text-amber-700 bg-amber-100';
        return 'text-red-700 bg-red-100';
    }

    /**
     * Get the latest score of a specific type.
     */
    public function getScore(string $type): ?ContentScore
    {
        return $this->scores()->where('score_type', $type)->latest('scored_at')->first();
    }
}
