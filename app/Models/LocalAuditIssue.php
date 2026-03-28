<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalAuditIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'issue_type', 'severity', 'title',
        'description', 'recommendation', 'status', 'affected_entity',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }
}
