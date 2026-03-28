<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class RedirectMonitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'redirect_project_id',
        'url',
        'expected_status',
        'expected_target',
        'actual_status',
        'actual_target',
        'is_healthy',
        'last_checked_at',
    ];

    protected $casts = [
        'is_healthy' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(RedirectProject::class, 'redirect_project_id');
    }

    public function scopeHealthy(Builder $query): Builder
    {
        return $query->where('is_healthy', true);
    }

    public function scopeUnhealthy(Builder $query): Builder
    {
        return $query->where('is_healthy', false);
    }
}
