<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CannibalizationUrl extends Model
{
    use HasFactory;

    protected $fillable = [
        'cannibalization_group_id',
        'url',
        'clicks',
        'impressions',
        'avg_position',
        'ctr',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'ctr' => 'decimal:4',
        'avg_position' => 'decimal:2',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(CannibalizationGroup::class, 'cannibalization_group_id');
    }
}
