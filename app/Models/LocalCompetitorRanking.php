<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalCompetitorRanking extends Model
{
    use HasFactory;

    protected $fillable = [
        'competitor_id', 'keyword_id', 'pack_position',
        'organic_position', 'checked_at',
    ];

    protected $casts = [
        'checked_at' => 'datetime',
    ];

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(LocalCompetitor::class, 'competitor_id');
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(LocalKeyword::class, 'keyword_id');
    }
}
