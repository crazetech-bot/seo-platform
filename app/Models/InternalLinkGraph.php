<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLinkGraph extends Model
{
    use HasFactory;

    protected $table = 'internal_link_graph';

    protected $fillable = [
        'project_id',
        'node_url',
        'node_title',
        'node_type',
        'x_position',
        'y_position',
        'authority_score',
        'inbound_count',
        'outbound_count',
    ];

    protected $casts = [
        'x_position' => 'float',
        'y_position' => 'float',
        'authority_score' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
