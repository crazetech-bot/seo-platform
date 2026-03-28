<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentReadability extends Model
{
    use HasFactory;

    protected $table = 'content_readability';

    protected $fillable = [
        'content_page_id',
        'flesch_score',
        'flesch_kincaid_grade',
        'avg_sentence_length',
        'avg_word_length',
        'passive_voice_count',
        'complex_words_count',
        'paragraph_count',
        'analyzed_at',
    ];

    protected $casts = [
        'flesch_score' => 'decimal:2',
        'flesch_kincaid_grade' => 'decimal:2',
        'avg_sentence_length' => 'decimal:2',
        'avg_word_length' => 'decimal:2',
        'passive_voice_count' => 'integer',
        'complex_words_count' => 'integer',
        'paragraph_count' => 'integer',
        'analyzed_at' => 'datetime',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(ContentPage::class, 'content_page_id');
    }

    /**
     * Get reading ease label.
     */
    public function getReadingEaseLabel(): string
    {
        if ($this->flesch_score >= 90) return 'Very Easy';
        if ($this->flesch_score >= 70) return 'Easy';
        if ($this->flesch_score >= 60) return 'Standard';
        if ($this->flesch_score >= 50) return 'Fairly Difficult';
        if ($this->flesch_score >= 30) return 'Difficult';
        return 'Very Difficult';
    }

    /**
     * Get grade level label.
     */
    public function getGradeLabel(): string
    {
        if ($this->flesch_kincaid_grade <= 5) return 'Grade 5';
        if ($this->flesch_kincaid_grade <= 8) return 'Grade 6-8';
        if ($this->flesch_kincaid_grade <= 12) return 'Grade 9-12';
        return 'College Level';
    }

    /**
     * Get reading ease color.
     */
    public function getReadingEaseColor(): string
    {
        if ($this->flesch_score >= 70) return 'text-emerald-700 bg-emerald-100';
        if ($this->flesch_score >= 50) return 'text-amber-700 bg-amber-100';
        return 'text-red-700 bg-red-100';
    }

    /**
     * Estimate reading time in minutes.
     */
    public function getReadingTime(): int
    {
        $wordCount = $this->page?->word_count ?? 0;
        return max(1, (int) ceil($wordCount / 200));
    }
}
