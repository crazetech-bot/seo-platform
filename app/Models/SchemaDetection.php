<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemaDetection extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'page_url',
        'page_title',
        'schema_type',
        'raw_json',
        'is_valid',
        'validation_errors',
        'rich_result_eligible',
        'detected_at',
    ];

    protected $casts = [
        'is_valid' => 'boolean',
        'rich_result_eligible' => 'boolean',
        'validation_errors' => 'array',
        'detected_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SchemaProject::class, 'project_id');
    }

    public function validations(): HasMany
    {
        return $this->hasMany(SchemaValidation::class, 'detection_id');
    }
}
