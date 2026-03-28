<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'domain',
        'gsc_property',
        'ga_property_id',
        'description',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function keywords(): HasMany
    {
        return $this->hasMany(Keyword::class);
    }

    public function searchPerformance(): HasMany
    {
        return $this->hasMany(SearchPerformance::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }

    public function latestSync(string $type = 'gsc_performance'): ?SyncLog
    {
        return $this->syncLogs()
            ->where('type', $type)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();
    }

    public function crawlBatches(): HasMany
    {
        return $this->hasMany(CrawlBatch::class);
    }

    public function pageAudits(): HasMany
    {
        return $this->hasMany(PageAudit::class);
    }

    public function seoIssues(): HasMany
    {
        return $this->hasMany(SeoIssue::class);
    }

    public function backlinks(): HasMany
    {
        return $this->hasMany(Backlink::class);
    }

    public function backlinkSnapshots(): HasMany
    {
        return $this->hasMany(BacklinkSnapshot::class);
    }

    public function rankTrackings(): HasMany
    {
        return $this->hasMany(RankTracking::class);
    }

    public function rankTrackingConfigs(): HasMany
    {
        return $this->hasMany(RankTrackingConfig::class);
    }

    public function analyticsData(): HasMany
    {
        return $this->hasMany(AnalyticsData::class);
    }

    public function analyticsTopPages(): HasMany
    {
        return $this->hasMany(AnalyticsTopPage::class);
    }

    public function analyticsTrafficSources(): HasMany
    {
        return $this->hasMany(AnalyticsTrafficSource::class);
    }

    public function siteSpeedPages(): HasMany
    {
        return $this->hasMany(SiteSpeedPage::class);
    }

    public function siteSpeedResults(): HasMany
    {
        return $this->hasMany(SiteSpeedResult::class);
    }

    public function keywordOpportunities(): HasMany
    {
        return $this->hasMany(KeywordOpportunity::class);
    }

    public function topicClusters(): HasMany
    {
        return $this->hasMany(KeywordTopicCluster::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
