<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class SitemapFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'url',
        'type',
        'parent_id',
        'discovery_method',
        'http_status',
        'url_count',
        'size_bytes',
        'last_modified',
        'is_valid',
        'error_message',
        'parse_errors',
        'content_type',
        'is_compressed',
        'encoding',
        'fetched_at',
    ];

    protected $casts = [
        'is_valid' => 'boolean',
        'is_compressed' => 'boolean',
        'parse_errors' => 'array',
        'last_modified' => 'datetime',
        'fetched_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(SitemapFile::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(SitemapFile::class, 'parent_id');
    }

    public function urls(): HasMany
    {
        return $this->hasMany(SitemapUrl::class, 'sitemap_file_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SitemapIssue::class, 'sitemap_file_id');
    }

    public function scopeIndexes(Builder $query): Builder
    {
        return $query->where('type', 'index');
    }

    public function scopeUrlsets(Builder $query): Builder
    {
        return $query->where('type', 'urlset');
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('is_valid', true);
    }

    public function isIndex(): bool
    {
        return $this->type === 'index';
    }

    public function formattedSize(): string
    {
        if (!$this->size_bytes) return 'N/A';
        if ($this->size_bytes < 1024) return $this->size_bytes . ' B';
        if ($this->size_bytes < 1048576) return round($this->size_bytes / 1024, 1) . ' KB';
        return round($this->size_bytes / 1048576, 2) . ' MB';
    }
}
