<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class SitemapIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'sitemap_project_id',
        'sitemap_file_id',
        'sitemap_url_id',
        'issue_type',
        'severity',
        'title',
        'description',
        'affected_url',
        'recommendation',
        'status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SitemapProject::class, 'sitemap_project_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(SitemapFile::class, 'sitemap_file_id');
    }

    public function sitemapUrl(): BelongsTo
    {
        return $this->belongsTo(SitemapUrl::class, 'sitemap_url_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', 'critical');
    }

    public function scopeWarnings(Builder $query): Builder
    {
        return $query->where('severity', 'warning');
    }

    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('issue_type', $type);
    }
}
