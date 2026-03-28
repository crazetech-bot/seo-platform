<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitor_id',
        'metric',
        'value',
        'recorded_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }

    public static function record(int $competitorId, string $metric, float $value): self
    {
        return self::create([
            'competitor_id' => $competitorId,
            'metric' => $metric,
            'value' => $value,
            'recorded_at' => now(),
        ]);
    }

    public static function trend(int $competitorId, string $metric, int $days = 90)
    {
        return self::where('competitor_id', $competitorId)
            ->where('metric', $metric)
            ->where('recorded_at', '>=', now()->subDays($days))
            ->orderBy('recorded_at')
            ->get();
    }
}
