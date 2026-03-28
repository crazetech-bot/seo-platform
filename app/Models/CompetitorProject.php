<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitorProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'my_domain',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function competitors(): HasMany
    {
        return $this->hasMany(Competitor::class, 'project_id');
    }

    public function keywordGaps(): HasMany
    {
        return $this->hasMany(CompetitorKeywordGap::class, 'project_id');
    }
}
