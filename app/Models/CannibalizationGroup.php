<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CannibalizationGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'cannibalization_project_id',
        'keyword',
        'url_count',
        'total_clicks',
        'total_impressions',
        'avg_position',
        'severity',
        'ai_recommendation',
        'status',
    ];

    protected $casts = [
        'avg_position' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(CannibalizationProject::class, 'cannibalization_project_id');
    }

    public function urls(): HasMany
    {
        return $this->hasMany(CannibalizationUrl::class, 'cannibalization_group_id');
    }

    public function scopeCritical(Builder $query): Builder
    {
        return $query->where('severity', 'critical');
    }

    public function scopeHigh(Builder $query): Builder
    {
        return $query->where('severity', 'high');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', 'resolved');
    }

    public function primaryUrl(): ?CannibalizationUrl
    {
        return $this->urls()->where('is_primary', true)->first();
    }
}
