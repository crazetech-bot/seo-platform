<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'source_url',
        'target_url',
        'anchor_text',
        'anchor_type',
        'is_follow',
        'is_broken',
        'http_status',
        'link_position',
        'source_page_title',
        'target_page_title',
        'discovered_at',
    ];

    protected $casts = [
        'is_follow' => 'boolean',
        'is_broken' => 'boolean',
        'discovered_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
