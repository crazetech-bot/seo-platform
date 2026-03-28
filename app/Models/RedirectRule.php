<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class RedirectRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'redirect_project_id',
        'source_url',
        'target_url',
        'status_code',
        'is_active',
        'http_status',
        'final_url',
        'response_time_ms',
        'last_checked_at',
        'source',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(RedirectProject::class, 'redirect_project_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBroken(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('http_status', '>=', 400)->orWhere('http_status', 0)->orWhereNull('http_status');
        });
    }

    public function scopeRedirected(Builder $query): Builder
    {
        return $query->whereIn('http_status', [301, 302, 307, 308]);
    }
}
