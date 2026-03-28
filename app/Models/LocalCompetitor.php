<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalCompetitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'business_name', 'gbp_place_id', 'address',
        'phone', 'category', 'avg_rating', 'review_count',
        'local_pack_appearances', 'website_url', 'added_at',
    ];

    protected $casts = [
        'added_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(LocalCompetitorRanking::class, 'competitor_id');
    }
}
