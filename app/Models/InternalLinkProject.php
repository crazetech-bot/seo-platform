<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternalLinkProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'status',
        'max_pages',
        'max_depth',
        'exclude_patterns',
        'error_message',
        'pages_crawled',
        'links_found',
        'last_crawled_at',
    ];

    protected $casts = [
        'last_crawled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(InternalLink::class, 'project_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(InternalLinkPage::class, 'project_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(InternalLinkIssue::class, 'project_id');
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(InternalLinkOpportunity::class, 'project_id');
    }

    public function graphNodes(): HasMany
    {
        return $this->hasMany(InternalLinkGraph::class, 'project_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(InternalLinkSnapshot::class, 'project_id');
    }
}
