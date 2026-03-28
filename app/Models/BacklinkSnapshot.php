<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BacklinkSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'date',
        'total_backlinks',
        'dofollow_count',
        'nofollow_count',
        'referring_domains',
        'new_backlinks',
        'lost_backlinks',
        'avg_domain_authority',
    ];

    protected $casts = [
        'date' => 'date',
        'total_backlinks' => 'integer',
        'dofollow_count' => 'integer',
        'nofollow_count' => 'integer',
        'referring_domains' => 'integer',
        'new_backlinks' => 'integer',
        'lost_backlinks' => 'integer',
        'avg_domain_authority' => 'decimal:2',
    ];

    // ── Relationships ──

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ── Helpers ──

    public function getDofollowRatio(): float
    {
        if ($this->total_backlinks === 0) {
            return 0;
        }

        return round(($this->dofollow_count / $this->total_backlinks) * 100, 1);
    }

    public function getNetGrowth(): int
    {
        return $this->new_backlinks - $this->lost_backlinks;
    }
}
