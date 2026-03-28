<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'name',
        'schema_type',
        'template_json',
        'description',
        'variables',
        'is_global',
        'usage_count',
    ];

    protected $casts = [
        'template_json' => 'array',
        'variables' => 'array',
        'is_global' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SchemaProject::class, 'project_id');
    }
}
