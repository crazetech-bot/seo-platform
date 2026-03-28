<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalRankSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'keyword', 'pack_position',
        'organic_position', 'pack_competitors', 'recorded_at',
    ];

    protected $casts = [
        'pack_competitors' => 'array',
        'recorded_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }
}
