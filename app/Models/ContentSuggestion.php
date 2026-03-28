<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentSuggestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_page_id',
        'suggestion_type',
        'original_text',
        'suggested_text',
        'reason',
        'impact_score',
        'status',
    ];

    protected $casts = [
        'impact_score' => 'decimal:2',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * Get suggestion type label.
     */
    public function getTypeLabel(): string
    {
        return match ($this->suggestion_type) {
            'title' => 'Title Tag',
            'meta' => 'Meta Description',
            'heading' => 'Heading',
            'paragraph' => 'Paragraph',
            'internal_link' => 'Internal Link',
            'cta' => 'Call to Action',
            'faq' => 'FAQ',
            'schema' => 'Schema Markup',
            default => ucfirst($this->suggestion_type),
        };
    }

    /**
     * Get suggestion type icon color.
     */
    public function getTypeColor(): string
    {
        return match ($this->suggestion_type) {
            'title' => 'text-blue-600 bg-blue-100',
            'meta' => 'text-indigo-600 bg-indigo-100',
            'heading' => 'text-violet-600 bg-violet-100',
            'paragraph' => 'text-gray-600 bg-gray-100',
            'internal_link' => 'text-emerald-600 bg-emerald-100',
            'cta' => 'text-rose-600 bg-rose-100',
            'faq' => 'text-amber-600 bg-amber-100',
            'schema' => 'text-cyan-600 bg-cyan-100',
            default => 'text-gray-600 bg-gray-100',
        };
    }
}
