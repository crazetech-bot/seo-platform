<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SitemapProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'sitemap_url',
        'status',
        'health_score',
        'total_urls',
        'total_files',
        'total_issues',
        'error_message',
        'last_analyzed_at',
    ];

    protected $casts = [
        'health_score' => 'decimal:2',
        'last_analyzed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(SitemapFile::class, 'sitemap_project_id');
    }

    public function urls(): HasMany
    {
        return $this->hasMany(SitemapUrl::class, 'sitemap_project_id');
    }

    public function crawlUrls(): HasMany
    {
        return $this->hasMany(SitemapCrawlUrl::class, 'sitemap_project_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SitemapIssue::class, 'sitemap_project_id');
    }

    public function gscComparisons(): HasMany
    {
        return $this->hasMany(SitemapGscComparison::class, 'sitemap_project_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(SitemapSnapshot::class, 'sitemap_project_id');
    }

    public function markFetching(): void
    {
        $this->update(['status' => 'fetching', 'error_message' => null]);
    }

    public function markValidating(): void
    {
        $this->update(['status' => 'validating']);
    }

    public function markComparing(): void
    {
        $this->update(['status' => 'comparing']);
    }

    public function markScoring(): void
    {
        $this->update(['status' => 'scoring']);
    }

    public function markCompleted(float $healthScore = null): void
    {
        $this->update([
            'status' => 'completed',
            'health_score' => $healthScore,
            'last_analyzed_at' => now(),
        ]);
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => mb_substr($message, 0, 255),
        ]);
    }

    public function healthGrade(): string
    {
        if ($this->health_score === null) return 'N/A';
        if ($this->health_score >= 80) return 'A';
        if ($this->health_score >= 60) return 'B';
        if ($this->health_score >= 40) return 'C';
        if ($this->health_score >= 20) return 'D';
        return 'F';
    }
}
