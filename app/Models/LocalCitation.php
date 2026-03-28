<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalCitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id', 'directory_name', 'directory_url', 'listing_url',
        'business_name', 'address', 'phone', 'website', 'category',
        'nap_status', 'issues', 'last_checked_at',
    ];

    protected $casts = [
        'issues' => 'array',
        'last_checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(LocalSeoProject::class, 'project_id');
    }

    public function napIssues(): HasMany
    {
        return $this->hasMany(LocalNapIssue::class, 'citation_id');
    }
}
