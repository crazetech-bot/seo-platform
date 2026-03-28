<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchemaProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'status',
        'business_name',
        'business_address',
        'business_phone',
        'logo_url',
        'site_name',
        'error_message',
        'pages_scanned',
        'schemas_found',
        'last_scanned_at',
    ];

    protected $casts = [
        'last_scanned_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detections(): HasMany
    {
        return $this->hasMany(SchemaDetection::class, 'project_id');
    }

    public function templates(): HasMany
    {
        return $this->hasMany(SchemaTemplate::class, 'project_id');
    }

    public function generated(): HasMany
    {
        return $this->hasMany(SchemaGenerated::class, 'project_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SchemaIssue::class, 'project_id');
    }

    public function richResults(): HasMany
    {
        return $this->hasMany(SchemaRichResult::class, 'project_id');
    }
}
