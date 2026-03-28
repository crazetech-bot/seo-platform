<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KeywordTopicCluster extends Model
{
    protected $table = 'keyword_topic_clusters';

    protected $fillable = [
        'project_id',
        'name',
        'pillar_keyword',
        'cluster_keywords',
        'total_volume',
        'avg_difficulty',
        'traffic_forecast',
        'linking_structure',
        'ai_response',
    ];

    protected $casts = [
        'cluster_keywords' => 'array',
        'linking_structure' => 'array',
        'ai_response' => 'array',
        'total_volume' => 'integer',
        'avg_difficulty' => 'decimal:2',
        'traffic_forecast' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the number of cluster keywords.
     */
    public function getClusterSize(): int
    {
        return count($this->cluster_keywords ?? []);
    }

    /**
     * Get difficulty rating label.
     */
    public function getDifficultyRating(): string
    {
        $d = $this->avg_difficulty ?? 0;
        if ($d >= 70) return 'Hard';
        if ($d >= 40) return 'Medium';
        return 'Easy';
    }

    /**
     * Get difficulty color for display.
     */
    public function getDifficultyColor(): string
    {
        $d = $this->avg_difficulty ?? 0;
        if ($d >= 70) return 'text-rose-600';
        if ($d >= 40) return 'text-amber-600';
        return 'text-emerald-600';
    }
}
