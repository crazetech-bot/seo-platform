<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsTrafficSource extends Model
{
    protected $fillable = [
        'project_id',
        'date',
        'source',
        'medium',
        'sessions',
        'users',
        'conversions',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
