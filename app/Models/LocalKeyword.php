<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalKeyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'keyword', 'location_modifier', 'search_volume',
        'local_pack_present', 'local_pack_position', 'organic_position',
        'our_url', 'competitor_name', 'competitor_url',
        'intent_type', 'checked_at',
    ];

    protected $casts = [
        'local_pack_present' => 'boolean',
        'checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }

    public function rankings(): HasMany
    {
        return $this->hasMany(LocalKeywordRanking::class, 'keyword_id');
    }

    public function latestRanking()
    {
        return $this->hasOne(LocalKeywordRanking::class, 'keyword_id')->latestOfMany();
    }
}
