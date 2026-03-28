<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemaGenerated extends Model
{
    use HasFactory;

    protected $table = 'schema_generated';

    protected $fillable = [
        'project_id',
        'page_url',
        'page_title',
        'schema_type',
        'generated_json',
        'status',
        'deployment_method',
    ];

    protected $casts = [
        'generated_json' => 'array',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SchemaProject::class, 'project_id');
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(SchemaDeployment::class, 'schema_generated_id');
    }
}
