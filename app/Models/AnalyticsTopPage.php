<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsTopPage extends Model
{
    protected $fillable = [
        'project_id',
        'date',
        'page_path',
        'page_title',
        'sessions',
        'page_views',
        'active_users',
        'event_count',
        'bounce_rate',
        'avg_time_on_page',
    ];

    protected $casts = [
        'date' => 'date',
        'avg_time_on_page' => 'decimal:2',
        'bounce_rate' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
