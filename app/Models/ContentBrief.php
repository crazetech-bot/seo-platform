<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentBrief extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword',
        'target_url',
        'content_type',
        'target_word_count',
        'brief_data',
        'status',
    ];

    protected $casts = [
        'brief_data' => 'array',
        'target_word_count' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(ContentProject::class, 'project_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ContentBriefSection::class, 'brief_id')->orderBy('sort_order');
    }

    /**
     * Get status badge styling.
     */
    public function getStatusBadge(): string
    {
        return match ($this->status) {
            'draft' => 'bg-gray-100 text-gray-600',
            'in_progress' => 'bg-blue-100 text-blue-700',
            'published' => 'bg-emerald-100 text-emerald-700',
            'optimized' => 'bg-violet-100 text-violet-700',
            default => 'bg-gray-100 text-gray-600',
        };
    }
}
