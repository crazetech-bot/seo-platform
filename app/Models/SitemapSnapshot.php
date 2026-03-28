<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitemapSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'health_score',
        'total_urls',
        'total_files',
        'total_issues',
        'critical_issues',
        'warning_issues',
        'info_issues',
        'urls_with_200',
        'urls_with_redirect',
        'urls_with_error',
        'indexable_urls',
        'non_indexable_urls',
        'in_sitemap_and_crawl',
        'in_sitemap_only',
        'in_crawl_only',
        'in_gsc_only',
        'accessibility_score',
        'url_quality_score',
        'coverage_score',
        'metadata_score',
        'gsc_alignment_score',
        'ai_analysis',
        'snapshot_at',
    ];

    protected $casts = [
        'health_score' => 'decimal:2',
        'accessibility_score' => 'decimal:2',
        'url_quality_score' => 'decimal:2',
        'coverage_score' => 'decimal:2',
        'metadata_score' => 'decimal:2',
        'gsc_alignment_score' => 'decimal:2',
        'ai_analysis' => 'array',
        'snapshot_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }
}
