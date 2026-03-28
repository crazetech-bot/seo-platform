<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class SitemapGscComparison extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'url',
        'url_hash',
        'in_sitemap',
        'in_crawl',
        'in_gsc',
        'gsc_clicks',
        'gsc_impressions',
        'gsc_position',
        'classification',
    ];

    protected $casts = [
        'in_sitemap' => 'boolean',
        'in_crawl' => 'boolean',
        'in_gsc' => 'boolean',
        'gsc_position' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }

    public function scopeInAllThree(Builder $query): Builder
    {
        return $query->where('classification', 'all_three');
    }

    public function scopeInSitemapOnly(Builder $query): Builder
    {
        return $query->where('classification', 'sitemap_only');
    }

    public function scopeInCrawlOnly(Builder $query): Builder
    {
        return $query->where('classification', 'crawl_only');
    }

    public function scopeInGscOnly(Builder $query): Builder
    {
        return $query->where('classification', 'gsc_only');
    }

    public function scopeSitemapAndCrawl(Builder $query): Builder
    {
        return $query->where('classification', 'sitemap_crawl');
    }

    public function scopeSitemapAndGsc(Builder $query): Builder
    {
        return $query->where('classification', 'sitemap_gsc');
    }

    public function scopeCrawlAndGsc(Builder $query): Builder
    {
        return $query->where('classification', 'crawl_gsc');
    }
}
