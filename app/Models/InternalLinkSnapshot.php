<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLinkSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'total_links',
        'total_pages',
        'orphan_count',
        'sink_count',
        'broken_count',
        'avg_depth',
        'link_score',
        'recorded_at',
    ];

    protected $casts = [
        'avg_depth' => 'float',
        'link_score' => 'float',
        'recorded_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
