<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'seo_report_id',
        'frequency',
        'day_of_week',
        'day_of_month',
        'email_recipients',
        'is_active',
        'last_sent_at',
        'next_send_at',
    ];

    protected $casts = [
        'email_recipients' => 'array',
        'is_active' => 'boolean',
        'last_sent_at' => 'datetime',
        'next_send_at' => 'datetime',
        'day_of_week' => 'integer',
        'day_of_month' => 'integer',
    ];

    // ── Relationships ──

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(SeoReport::class, 'seo_report_id');
    }

    // ── Methods ──

    public function isDue(): bool
    {
        return $this->is_active && $this->next_send_at && $this->next_send_at->lte(now());
    }

    // ── Scopes ──

    public function scopeDue($query)
    {
        return $query->where('is_active', true)
            ->whereNotNull('next_send_at')
            ->where('next_send_at', '<=', now());
    }

    // ── Helpers ──

    public function calculateNextSendAt(): Carbon
    {
        $now = now();

        return match ($this->frequency) {
            'weekly' => $now->copy()->next($this->day_of_week ?? Carbon::MONDAY)->startOfDay()->addHours(8),
            'biweekly' => $now->copy()->next($this->day_of_week ?? Carbon::MONDAY)->addWeek()->startOfDay()->addHours(8),
            'monthly' => $now->copy()->addMonth()->day(min($this->day_of_month ?? 1, 28))->startOfDay()->addHours(8),
            default => $now->copy()->addWeek()->startOfDay()->addHours(8),
        };
    }
}
