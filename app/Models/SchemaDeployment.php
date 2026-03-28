<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaDeployment extends Model
{
    use HasFactory;

    protected $fillable = [
        'schema_generated_id',
        'method',
        'gtm_tag_id',
        'code_snippet',
        'deployed_at',
        'deployed_by',
    ];

    protected $casts = [
        'deployed_at' => 'datetime',
    ];

    public function schemaGenerated(): BelongsTo
    {
        return $this->belongsTo(SchemaGenerated::class, 'schema_generated_id');
    }
}
