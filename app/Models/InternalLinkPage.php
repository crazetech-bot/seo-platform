<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLinkPage extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'url',
        'title',
        'inbound_links_count',
        'outbound_links_count',
        'unique_inbound_count',
        'unique_outbound_count',
        'is_orphan',
        'is_sink',
        'page_authority_score',
        'depth_from_homepage',
        'word_count',
        'http_status',
        'last_crawled_at',
    ];

    protected $casts = [
        'is_orphan' => 'boolean',
        'is_sink' => 'boolean',
        'page_authority_score' => 'float',
        'last_crawled_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
