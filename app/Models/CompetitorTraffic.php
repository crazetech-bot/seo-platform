<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorTraffic extends Model
{
    use HasFactory;

    protected $table = 'competitor_traffic';

    protected $fillable = [
        'competitor_id',
        'country_code',
        'country_name',
        'continent',
        'traffic_share',
        'estimated_visits',
        'trend',
        'checked_at',
    ];

    protected $casts = [
        'traffic_share' => 'decimal:3',
        'estimated_visits' => 'integer',
        'trend' => 'array',
        'checked_at' => 'datetime',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class);
    }

    public function getTrafficSharePercent(): string
    {
        return round($this->traffic_share * 100, 1) . '%';
    }
}
