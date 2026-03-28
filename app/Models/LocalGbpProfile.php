<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalGbpProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'gbp_place_id', 'gbp_account_id', 'gbp_location_id',
        'business_name', 'category', 'address', 'phone', 'website',
        'hours', 'attributes', 'description', 'photos_count',
        'total_reviews', 'avg_rating', 'is_verified', 'is_suspended',
        'completeness_score', 'last_synced_at',
    ];

    protected $casts = [
        'hours' => 'array',
        'attributes' => 'array',
        'is_verified' => 'boolean',
        'is_suspended' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }

    public function insights(): HasMany
    {
        return $this->hasMany(LocalGbpInsight::class, 'gbp_profile_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LocalGbpReview::class, 'gbp_profile_id');
    }
}
