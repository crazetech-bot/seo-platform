<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorSerpFeature extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitor_id',
        'keyword',
        'feature_type',
        'url',
        'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public const FEATURE_TYPES = [
        'featured_snippet',
        'people_also_ask',
        'image_pack',
        'local_pack',
        'ai_overview',
        'video',
        'top_stories',
        'site_links',
        'knowledge_panel',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }

    public function getFeatureLabel(): string
    {
        return match ($this->feature_type) {
            'featured_snippet' => 'Featured Snippet',
            'people_also_ask' => 'People Also Ask',
            'image_pack' => 'Image Pack',
            'local_pack' => 'Local Pack',
            'ai_overview' => 'AI Overview',
            'video' => 'Video',
            'top_stories' => 'Top Stories',
            'site_links' => 'Site Links',
            'knowledge_panel' => 'Knowledge Panel',
            default => ucfirst(str_replace('_', ' ', $this->feature_type)),
        };
    }

    public function getFeatureIcon(): string
    {
        return match ($this->feature_type) {
            'featured_snippet' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
            'people_also_ask' => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'image_pack' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
            'video' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
            default => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        };
    }
}
