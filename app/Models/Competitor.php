<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'domain',
        'label',
        'added_at',
    ];

    protected $casts = [
        'added_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(CompetitorProject::class, 'project_id');
    }

    public function traffic(): HasMany
    {
        return $this->hasMany(CompetitorTraffic::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(CompetitorKeyword::class);
    }

    public function serpFeatures(): HasMany
    {
        return $this->hasMany(CompetitorSerpFeature::class);
    }

    public function ads(): HasMany
    {
        return $this->hasMany(CompetitorAd::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(CompetitorSnapshot::class);
    }

    public function latestSnapshot(string $metric): ?CompetitorSnapshot
    {
        return $this->snapshots()
            ->where('metric', $metric)
            ->orderByDesc('recorded_at')
            ->first();
    }

    public function getDisplayName(): string
    {
        return $this->label ?: $this->domain;
    }
}
