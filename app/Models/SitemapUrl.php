<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class SitemapUrl extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'sitemap_file_id',
        'url',
        'url_hash',
        'lastmod',
        'changefreq',
        'priority',
        'lastmod_valid',
        'image_count',
        'video_count',
        'news_title',
        'news_publication_date',
    ];

    protected $casts = [
        'priority' => 'decimal:2',
        'lastmod_valid' => 'boolean',
        'lastmod' => 'datetime',
        'news_publication_date' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(SitemapFile::class, 'sitemap_file_id');
    }

    public function crawlUrl(): HasOne
    {
        return $this->hasOne(SitemapCrawlUrl::class, 'sitemap_url_id');
    }

    public static function urlHash(string $url): string
    {
        return hash('sha256', strtolower(rtrim($url, '/')));
    }

    public function scopeWithLastmod(Builder $query): Builder
    {
        return $query->whereNotNull('lastmod');
    }

    public function scopeWithoutLastmod(Builder $query): Builder
    {
        return $query->whereNull('lastmod');
    }
}
