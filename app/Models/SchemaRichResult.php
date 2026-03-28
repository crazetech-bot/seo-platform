<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaRichResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'page_url',
        'schema_type',
        'rich_result_type',
        'is_eligible',
        'eligibility_reasons',
        'preview_data',
        'checked_at',
    ];

    protected $casts = [
        'is_eligible' => 'boolean',
        'eligibility_reasons' => 'array',
        'preview_data' => 'array',
        'checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SchemaProject::class, 'project_id');
    }
}
