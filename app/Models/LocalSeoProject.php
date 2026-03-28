<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LocalSeoProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'business_name', 'primary_category',
        'website_url', 'primary_phone', 'primary_address',
        'primary_city', 'primary_state', 'primary_zip',
        'primary_country', 'latitude', 'longitude',
        'status', 'error_message', 'local_seo_score', 'last_audited_at',
    ];

    protected $casts = [
        'last_audited_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gbpProfile(): HasOne
    {
        return $this->hasOne(LocalGbpProfile::class, 'project_id');
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(LocalKeyword::class, 'project_id');
    }

    public function citations(): HasMany
    {
        return $this->hasMany(LocalCitation::class, 'project_id');
    }

    public function napIssues(): HasMany
    {
        return $this->hasMany(LocalNapIssue::class, 'project_id');
    }

    public function competitors(): HasMany
    {
        return $this->hasMany(LocalCompetitor::class, 'project_id');
    }

    public function rankSnapshots(): HasMany
    {
        return $this->hasMany(LocalRankSnapshot::class, 'project_id');
    }

    public function auditIssues(): HasMany
    {
        return $this->hasMany(LocalAuditIssue::class, 'project_id');
    }

    /**
     * Get the full canonical address string.
     */
    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->primary_address,
            $this->primary_city,
            $this->primary_state,
            $this->primary_zip,
            $this->primary_country,
        ])->filter()->implode(', ');
    }
}
