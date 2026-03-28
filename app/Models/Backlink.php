<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Backlink extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'source_url',
        'source_domain',
        'target_url',
        'anchor_text',
        'link_type',
        'first_seen_at',
        'last_seen_at',
        'is_active',
        'domain_authority',
        'page_authority',
        'spam_score',
        'status',
        'http_status',
        'discovered_via',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'domain_authority' => 'integer',
        'page_authority' => 'integer',
        'spam_score' => 'integer',
        'http_status' => 'integer',
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    // ── Relationships ──

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ── Scopes ──

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeLost($query)
    {
        return $query->where('status', 'lost');
    }

    public function scopeBroken($query)
    {
        return $query->where('status', 'broken');
    }

    public function scopeDofollow($query)
    {
        return $query->where('link_type', 'dofollow');
    }

    public function scopeNofollow($query)
    {
        return $query->where('link_type', 'nofollow');
    }

    public function scopeHighAuthority($query, int $minDa = 50)
    {
        return $query->where('domain_authority', '>=', $minDa);
    }

    public function scopeFromDomain($query, string $domain)
    {
        return $query->where('source_domain', $domain);
    }

    // ── Helpers ──

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'lost' => 'Lost',
            'broken' => 'Broken',
            default => ucfirst($this->status),
        };
    }

    public function getStatusColor(): string
    {
        return match ($this->status) {
            'active' => 'emerald',
            'lost' => 'rose',
            'broken' => 'amber',
            default => 'gray',
        };
    }

    public function getLinkTypeLabel(): string
    {
        return match ($this->link_type) {
            'dofollow' => 'Dofollow',
            'nofollow' => 'Nofollow',
            'ugc' => 'UGC',
            'sponsored' => 'Sponsored',
            default => ucfirst($this->link_type),
        };
    }
}
