<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaIssue extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'page_url',
        'issue_type',
        'severity',
        'schema_type',
        'description',
        'recommendation',
        'affected_field',
        'status',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SchemaProject::class, 'project_id');
    }
}
