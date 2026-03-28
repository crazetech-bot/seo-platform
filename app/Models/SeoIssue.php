<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_audit_id',
        'project_id',
        'crawl_batch_id',
        'url',
        'issue_code',
        'severity',
        'category',
        'title',
        'description',
        'recommendation',
        'details',
        'impact_score',
        'status',
        'fixed_at',
    ];

    protected $casts = [
        'details' => 'array',
        'impact_score' => 'decimal:2',
        'fixed_at' => 'datetime',
    ];

    // ── Relationships ──

    public function pageAudit(): BelongsTo
    {
        return $this->belongsTo(PageAudit::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function crawlBatch(): BelongsTo
    {
        return $this->belongsTo(CrawlBatch::class);
    }

    // ── Helpers ──

    public function getSeverityIcon(): string
    {
        return match ($this->severity) {
            'critical' => '🔴',
            'warning' => '🟡',
            'info' => '🔵',
            default => '⚪',
        };
    }

    public function getSeverityLabel(): string
    {
        return match ($this->severity) {
            'critical' => 'Critical',
            'warning' => 'Warning',
            'info' => 'Info',
            default => 'Unknown',
        };
    }

    public function markFixed(): void
    {
        $this->update([
            'status' => 'fixed',
            'fixed_at' => now(),
        ]);
    }

    public function markIgnored(): void
    {
        $this->update(['status' => 'ignored']);
    }

    // ── Scopes ──

    public function scopeCritical($query)
    {
        return $query->where('severity', 'critical');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeHighImpact($query, float $threshold = 70)
    {
        return $query->where('impact_score', '>=', $threshold);
    }
}
