<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword_id',
        'keyword_text',
        'url',
        'position',
        'previous_position',
        'position_change',
        'search_engine',
        'device',
        'country',
        'search_volume',
        'tracked_at',
    ];

    protected $casts = [
        'position' => 'integer',
        'previous_position' => 'integer',
        'position_change' => 'integer',
        'search_volume' => 'integer',
        'tracked_at' => 'date',
    ];

    // ── Relationships ──

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }

    // ── Scopes ──

    public function scopeImproved($query)
    {
        return $query->where('position_change', '>', 0);
    }

    public function scopeDeclined($query)
    {
        return $query->where('position_change', '<', 0);
    }

    public function scopeNoChange($query)
    {
        return $query->where('position_change', 0)->whereNotNull('previous_position');
    }

    public function scopeTopThree($query)
    {
        return $query->where('position', '<=', 3);
    }

    public function scopeFirstPage($query)
    {
        return $query->where('position', '<=', 10);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('tracked_at', $date);
    }

    // ── Helpers ──

    public function getChangeIndicator(): array
    {
        if ($this->position_change > 0) {
            return ['icon' => '↑', 'color' => 'text-emerald-600', 'label' => '+' . $this->position_change];
        }
        if ($this->position_change < 0) {
            return ['icon' => '↓', 'color' => 'text-rose-600', 'label' => (string) $this->position_change];
        }
        return ['icon' => '—', 'color' => 'text-gray-400', 'label' => '0'];
    }

    public function getPositionColor(): string
    {
        if (!$this->position) return 'text-gray-400';
        return match (true) {
            $this->position <= 3 => 'text-emerald-600',
            $this->position <= 10 => 'text-blue-600',
            $this->position <= 20 => 'text-amber-600',
            default => 'text-gray-600',
        };
    }
}
