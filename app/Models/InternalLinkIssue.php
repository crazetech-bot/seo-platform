<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalLinkIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'issue_type',
        'severity',
        'source_url',
        'target_url',
        'anchor_text',
        'description',
        'recommendation',
        'status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternalLinkProject::class, 'project_id');
    }
}
