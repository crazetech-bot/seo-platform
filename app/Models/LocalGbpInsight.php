<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalGbpInsight extends Model
{
    use HasFactory;

    protected $fillable = [
        'gbp_profile_id', 'date', 'views_search', 'views_maps',
        'clicks_website', 'clicks_directions', 'clicks_phone',
        'photo_views', 'photo_count', 'searches_direct',
        'searches_discovery', 'searches_branded',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(LocalGbpProfile::class, 'gbp_profile_id');
    }
}
