<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrawlBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'user_id',
        'status',
        'crawl_type',
        'max_pages',
        'max_depth',
        'respect_robots_txt',
        'delay_ms',
        'pages_discovered',
        'pages_crawled',
        'pages_failed',
        'avg_seo_score',
        'avg_content_score',
        'avg_technical_score',
        'total_issues',
        'health_score',
        'avg_ai_readiness_score',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'respect_robots_txt' => 'boolean',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'avg_seo_score' => 'decimal:2',
        'avg_content_score' => 'decimal:2',
        'avg_technical_score' => 'decimal:2',
        'health_score' => 'decimal:2',
        'avg_ai_readiness_score' => 'decimal:2',
    ];

    // ── Relationships ──

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pageAudits(): HasMany
    {
        return $this->hasMany(PageAudit::class);
    }

    // ── State Transitions ──

    public function markRunning(): void
    {
        $this->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    public function markCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function markFailed(string $error): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $error,
            'completed_at' => now(),
        ]);
    }

    public function markCancelled(): void
    {
        $this->update([
            'status' => 'cancelled',
            'completed_at' => now(),
        ]);
    }

    public function incrementCrawled(): void
    {
        $this->increment('pages_crawled');
    }

    public function incrementFailed(): void
    {
        $this->increment('pages_failed');
    }

    public function incrementDiscovered(int $count = 1): void
    {
        $this->increment('pages_discovered', $count);
    }

    // ── Helpers ──

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function progress(): float
    {
        if ($this->pages_discovered === 0) {
            return 0;
        }

        return round(($this->pages_crawled + $this->pages_failed) / $this->pages_discovered * 100, 1);
    }

    public function calculateSummaryScores(): void
    {
        $audits = $this->pageAudits()->whereNotNull('seo_score');

        $this->update([
            'avg_seo_score' => $audits->avg('seo_score'),
            'avg_content_score' => $audits->avg('content_score'),
            'avg_technical_score' => $audits->avg('technical_score'),
            'avg_ai_readiness_score' => $audits->avg('ai_readiness_score'),
            'total_issues' => $this->pageAudits()->sum('total_issues'),
        ]);
    }

    // ── Scopes ──

    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }
}
