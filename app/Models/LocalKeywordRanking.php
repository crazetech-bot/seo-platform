<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalKeywordRanking extends Model
{
    use HasFactory;

    protected $fillable = [
        'keyword_id', 'position', 'url', 'pack_position',
        'pack_present', 'featured_snippet', 'checked_at',
    ];

    protected $casts = [
        'pack_present' => 'boolean',
        'featured_snippet' => 'boolean',
        'checked_at' => 'datetime',
    ];

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(LocalKeyword::class, 'keyword_id');
    }
}
