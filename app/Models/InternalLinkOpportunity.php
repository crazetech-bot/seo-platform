<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLinkOpportunity extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'source_url',
        'target_url',
        'suggested_anchor',
        'reason',
        'relevance_score',
        'traffic_impact',
        'status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
