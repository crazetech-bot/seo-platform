<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteSpeedResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'url',
        'url_hash',
        'strategy',
        'performance_score',
        'lcp',
        'inp',
        'cls',
        'fcp',
        'si',
        'ttfb',
        'tbt',
        'opportunities',
        'diagnostics',
        'lighthouse_json',
        'tested_at',
    ];

    protected $casts = [
        'performance_score' => 'integer',
        'lcp' => 'float',
        'inp' => 'float',
        'cls' => 'float',
        'fcp' => 'float',
        'si' => 'float',
        'ttfb' => 'float',
        'tbt' => 'float',
        'opportunities' => 'array',
        'diagnostics' => 'array',
        'tested_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $result) {
            $result->url_hash = hash('sha256', $result->url);
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // --- Scopes ---

    public function scopeMobile($query)
    {
        return $query->where('strategy', 'mobile');
    }

    public function scopeDesktop($query)
    {
        return $query->where('strategy', 'desktop');
    }

    public function scopeForUrl($query, string $url)
    {
        return $query->where('url', $url);
    }

    // --- Helpers ---

    public function getScoreColor(): string
    {
        return match (true) {
            $this->performance_score >= 90 => 'text-emerald-600',
            $this->performance_score >= 50 => 'text-amber-600',
            default => 'text-rose-600',
        };
    }

    public function getScoreBgColor(): string
    {
        return match (true) {
            $this->performance_score >= 90 => 'bg-emerald-50 border-emerald-200',
            $this->performance_score >= 50 => 'bg-amber-50 border-amber-200',
            default => 'bg-rose-50 border-rose-200',
        };
    }

    public function getScoreRingColor(): string
    {
        return match (true) {
            $this->performance_score >= 90 => '#059669',
            $this->performance_score >= 50 => '#d97706',
            default => '#e11d48',
        };
    }

    public function getLcpStatus(): string
    {
        if ($this->lcp === null) return 'unknown';
        return match (true) {
            $this->lcp <= 2500 => 'good',
            $this->lcp <= 4000 => 'needs-improvement',
            default => 'poor',
        };
    }

    public function getInpStatus(): string
    {
        if ($this->inp === null) return 'unknown';
        return match (true) {
            $this->inp <= 200 => 'good',
            $this->inp <= 500 => 'needs-improvement',
            default => 'poor',
        };
    }

    public function getClsStatus(): string
    {
        if ($this->cls === null) return 'unknown';
        return match (true) {
            $this->cls <= 0.1 => 'good',
            $this->cls <= 0.25 => 'needs-improvement',
            default => 'poor',
        };
    }

    public static function ratingBadgeClass(string $status): string
    {
        return match ($status) {
            'good' => 'bg-emerald-100 text-emerald-700',
            'needs-improvement' => 'bg-amber-100 text-amber-700',
            'poor' => 'bg-rose-100 text-rose-700',
            default => 'bg-gray-100 text-gray-500',
        };
    }

    public static function ratingLabel(string $status): string
    {
        return match ($status) {
            'good' => 'Good',
            'needs-improvement' => 'Needs Improvement',
            'poor' => 'Poor',
            default => 'N/A',
        };
    }

    public function formatLcp(): string
    {
        if ($this->lcp === null) return '—';
        return $this->lcp >= 1000
            ? number_format($this->lcp / 1000, 1) . ' s'
            : round($this->lcp) . ' ms';
    }

    public function formatInp(): string
    {
        if ($this->inp === null) return '—';
        return round($this->inp) . ' ms';
    }

    public function formatCls(): string
    {
        if ($this->cls === null) return '—';
        return number_format($this->cls, 3);
    }

    public function formatFcp(): string
    {
        if ($this->fcp === null) return '—';
        return $this->fcp >= 1000
            ? number_format($this->fcp / 1000, 1) . ' s'
            : round($this->fcp) . ' ms';
    }

    public function formatTtfb(): string
    {
        if ($this->ttfb === null) return '—';
        return round($this->ttfb) . ' ms';
    }

    public function formatSi(): string
    {
        if ($this->si === null) return '—';
        return $this->si >= 1000
            ? number_format($this->si / 1000, 1) . ' s'
            : round($this->si) . ' ms';
    }

    public function formatTbt(): string
    {
        if ($this->tbt === null) return '—';
        return round($this->tbt) . ' ms';
    }
}
