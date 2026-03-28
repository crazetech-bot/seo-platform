<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsData extends Model
{
    protected $table = 'analytics_data';

    protected $fillable = [
        'project_id',
        'date',
        'sessions',
        'users',
        'new_users',
        'page_views',
        'bounce_rate',
        'avg_session_duration',
        'conversions',
    ];

    protected $casts = [
        'date' => 'date',
        'bounce_rate' => 'decimal:2',
        'avg_session_duration' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
