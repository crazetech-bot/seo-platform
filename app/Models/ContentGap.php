<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentGap extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'content_page_id',
        'missing_topic',
        'competitor_url',
        'search_volume',
        'priority_score',
        'status',
    ];

    protected $casts = [
        'search_volume' => 'integer',
        'priority_score' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentProject::class, 'project_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * Get priority badge styling.
     */
    public function getPriorityBadge(): string
    {
        if ($this->priority_score >= 70) return 'bg-red-100 text-red-700';
        if ($this->priority_score >= 40) return 'bg-amber-100 text-amber-700';
        return 'bg-gray-100 text-gray-600';
    }

    /**
     * Get priority label.
     */
    public function getPriorityLabel(): string
    {
        if ($this->priority_score >= 70) return 'High';
        if ($this->priority_score >= 40) return 'Medium';
        return 'Low';
    }
}
