<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'crawl_batch_id',
        'url',
        'url_hash',
        'http_status',
        'content_type',
        'response_time_ms',
        'page_size_bytes',
        'title',
        'title_length',
        'meta_description',
        'meta_description_length',
        'canonical_url',
        'robots_meta',
        'h1_tags',
        'h2_tags',
        'h3_tags',
        'word_count',
        'readability_score',
        'total_images',
        'images_without_alt',
        'images_with_empty_alt',
        'internal_links_count',
        'external_links_count',
        'broken_links_count',
        'internal_links',
        'external_links',
        'schema_types',
        'has_open_graph',
        'has_twitter_cards',
        'og_title',
        'og_description',
        'og_image',
        'has_viewport_meta',
        'charset',
        'language',
        'has_hreflang',
        'hreflang_tags',
        'is_https',
        'seo_score',
        'content_score',
        'technical_score',
        'content_hash',
        'redirect_chain',
        'redirect_count',
        'response_headers',
        'is_indexable',
        'ai_readiness_score',
        'total_issues',
        'critical_issues',
        'warning_issues',
        'info_issues',
        'audited_at',
    ];

    protected $casts = [
        'h1_tags' => 'array',
        'h2_tags' => 'array',
        'h3_tags' => 'array',
        'internal_links' => 'array',
        'external_links' => 'array',
        'schema_types' => 'array',
        'hreflang_tags' => 'array',
        'has_open_graph' => 'boolean',
        'has_twitter_cards' => 'boolean',
        'has_viewport_meta' => 'boolean',
        'has_hreflang' => 'boolean',
        'is_https' => 'boolean',
        'redirect_chain' => 'array',
        'response_headers' => 'array',
        'is_indexable' => 'boolean',
        'ai_readiness_score' => 'decimal:2',
        'seo_score' => 'decimal:2',
        'content_score' => 'decimal:2',
        'technical_score' => 'decimal:2',
        'readability_score' => 'decimal:2',
        'audited_at' => 'datetime',
    ];

    // ── Relationships ──

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function crawlBatch(): BelongsTo
    {
        return $this->belongsTo(CrawlBatch::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SeoIssue::class);
    }

    // ── Helpers ──

    public static function urlHash(string $url): string
    {
        return hash('sha256', strtolower(rtrim($url, '/')));
    }

    public function getSeoGrade(): string
    {
        if ($this->seo_score === null) return 'N/A';
        if ($this->seo_score >= 90) return 'A';
        if ($this->seo_score >= 80) return 'B';
        if ($this->seo_score >= 60) return 'C';
        if ($this->seo_score >= 40) return 'D';
        return 'F';
    }

    public function getGradeColor(): string
    {
        return match ($this->getSeoGrade()) {
            'A' => 'green',
            'B' => 'blue',
            'C' => 'yellow',
            'D' => 'orange',
            'F' => 'red',
            default => 'gray',
        };
    }

    public function hasIssuesBySeverity(string $severity): bool
    {
        return match ($severity) {
            'critical' => $this->critical_issues > 0,
            'warning' => $this->warning_issues > 0,
            'info' => $this->info_issues > 0,
            default => false,
        };
    }

    // ── Scopes ──

    public function scopeWithCriticalIssues($query)
    {
        return $query->where('critical_issues', '>', 0);
    }

    public function scopeLowScore($query, float $threshold = 60)
    {
        return $query->where('seo_score', '<', $threshold);
    }

    public function scopeForProject($query, int $projectId)
    {
        return $query->where('project_id', $projectId);
    }
}
