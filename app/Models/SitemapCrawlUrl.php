<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class SitemapCrawlUrl extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'sitemap_url_id',
        'url',
        'url_hash',
        'http_status',
        'is_indexable',
        'canonical_url',
        'has_canonical_mismatch',
        'is_https',
        'response_time_ms',
        'content_type',
        'robots_meta',
        'is_blocked_by_robots',
        'is_soft_404',
        'redirect_target',
        'validated_at',
    ];

    protected $casts = [
        'is_indexable' => 'boolean',
        'has_canonical_mismatch' => 'boolean',
        'is_https' => 'boolean',
        'is_blocked_by_robots' => 'boolean',
        'is_soft_404' => 'boolean',
        'validated_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }

    public function sitemapUrl(): BelongsTo
    {
        return $this->belongsTo(SitemapUrl::class, 'sitemap_url_id');
    }

    public function scopeHealthy(Builder $query): Builder
    {
        return $query->where('http_status', 200)->where('is_indexable', true);
    }

    public function scopeBroken(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereBetween('http_status', [400, 599])->orWhereNull('http_status');
        });
    }

    public function scopeRedirected(Builder $query): Builder
    {
        return $query->whereBetween('http_status', [300, 399]);
    }

    public function scopeNonIndexable(Builder $query): Builder
    {
        return $query->where('is_indexable', false);
    }

    public function scopeSoft404(Builder $query): Builder
    {
        return $query->where('is_soft_404', true);
    }
}
