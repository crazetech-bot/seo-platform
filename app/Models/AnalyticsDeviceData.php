<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsDeviceData extends Model
{
    protected $table = 'analytics_device_data';

    protected $fillable = [
        'project_id',
        'date',
        'device_category',
        'sessions',
        'users',
        'new_users',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
