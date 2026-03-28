<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentBriefSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'brief_id',
        'section_type',
        'heading',
        'talking_points',
        'word_count_target',
        'keywords_to_include',
        'sort_order',
    ];

    protected $casts = [
        'talking_points' => 'array',
        'keywords_to_include' => 'array',
        'word_count_target' => 'integer',
        'sort_order' => 'integer',
    ];

    public function brief(): BelongsTo
    {
        return $this->belongsTo(ContentBrief::class, 'brief_id');
    }

    /**
     * Get section type label.
     */
    public function getSectionLabel(): string
    {
        return match ($this->section_type) {
            'intro' => 'Introduction',
            'body' => 'Body Section',
            'faq' => 'FAQ Section',
            'conclusion' => 'Conclusion',
            'cta' => 'Call to Action',
            default => ucfirst($this->section_type),
        };
    }
}
