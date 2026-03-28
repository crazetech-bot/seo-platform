<?php

namespace App\Services;

use App\Models\Backlink;
use App\Models\BacklinkSnapshot;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BacklinkService
{
    /**
     * Aggregate stats for the backlink profile.
     */
    public function analyzeBacklinkProfile(Project $project): array
    {
        $backlinks = $project->backlinks();

        $totalLinks = $backlinks->count();
        $activeLinks = $backlinks->where('is_active', true)->count();
        $referringDomains = $project->backlinks()->distinct('source_domain')->count('source_domain');
        $dofollowCount = $project->backlinks()->where('link_type', 'dofollow')->count();
        $nofollowCount = $project->backlinks()->where('link_type', 'nofollow')->count();
        $avgDa = $project->backlinks()->whereNotNull('domain_authority')->avg('domain_authority');

        return [
            'total_links' => $totalLinks,
            'active_links' => $activeLinks,
            'referring_domains' => $referringDomains,
            'dofollow_count' => $dofollowCount,
            'nofollow_count' => $nofollowCount,
            'dofollow_ratio' => $totalLinks > 0 ? round(($dofollowCount / $totalLinks) * 100, 1) : 0,
            'avg_domain_authority' => $avgDa ? round($avgDa, 1) : null,
        ];
    }

    /**
     * Detect new and lost links compared to previous snapshot.
     */
    public function detectNewAndLostLinks(Project $project): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $newLinks = $project->backlinks()
            ->whereDate('first_seen_at', $today)
            ->count();

        $lostLinks = $project->backlinks()
            ->where('status', 'lost')
            ->whereDate('last_seen_at', '>=', $yesterday)
            ->count();

        return [
            'new' => $newLinks,
            'lost' => $lostLinks,
            'net' => $newLinks - $lostLinks,
        ];
    }

    /**
     * Get top referring domains by link count.
     */
    public function getTopReferringDomains(Project $project, int $limit = 20): array
    {
        return $project->backlinks()
            ->select('source_domain')
            ->selectRaw('COUNT(*) as link_count')
            ->selectRaw('AVG(domain_authority) as avg_da')
            ->selectRaw('MIN(first_seen_at) as first_seen')
            ->selectRaw('MAX(last_seen_at) as last_seen')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count')
            ->groupBy('source_domain')
            ->orderByDesc('link_count')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get anchor text distribution.
     */
    public function getAnchorTextDistribution(Project $project, int $limit = 30): array
    {
        $total = $project->backlinks()->whereNotNull('anchor_text')->where('anchor_text', '!=', '')->count();

        $anchors = $project->backlinks()
            ->select('anchor_text')
            ->selectRaw('COUNT(*) as count')
            ->whereNotNull('anchor_text')
            ->where('anchor_text', '!=', '')
            ->groupBy('anchor_text')
            ->orderByDesc('count')
            ->limit($limit)
            ->get();

        return $anchors->map(function ($anchor) use ($total) {
            return [
                'anchor_text' => $anchor->anchor_text,
                'count' => $anchor->count,
                'percentage' => $total > 0 ? round(($anchor->count / $total) * 100, 1) : 0,
            ];
        })->toArray();
    }

    /**
     * Get link type distribution (dofollow, nofollow, ugc, sponsored).
     */
    public function getLinkTypeDistribution(Project $project): array
    {
        $types = $project->backlinks()
            ->select('link_type')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('link_type')
            ->orderByDesc('count')
            ->get();

        $total = $types->sum('count');

        return $types->map(function ($type) use ($total) {
            return [
                'type' => $type->link_type,
                'count' => $type->count,
                'percentage' => $total > 0 ? round(($type->count / $total) * 100, 1) : 0,
            ];
        })->toArray();
    }

    /**
     * Get backlink growth trend from snapshots.
     */
    public function getBacklinkGrowthTrend(Project $project, int $days = 30): array
    {
        return BacklinkSnapshot::where('project_id', $project->id)
            ->where('date', '>=', now()->subDays($days)->toDateString())
            ->orderBy('date')
            ->get()
            ->map(function ($snapshot) {
                return [
                    'date' => $snapshot->date->format('M d'),
                    'total' => $snapshot->total_backlinks,
                    'new' => $snapshot->new_backlinks,
                    'lost' => $snapshot->lost_backlinks,
                    'referring_domains' => $snapshot->referring_domains,
                ];
            })
            ->toArray();
    }

    /**
     * Check if a backlink is still active by making an HTTP request.
     */
    public function checkBacklinkHealth(Backlink $backlink): array
    {
        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'SEOPlatform/1.0 BacklinkChecker'])
                ->get($backlink->source_url);

            $httpStatus = $response->status();
            $isActive = false;
            $status = 'broken';

            if ($response->successful()) {
                $body = $response->body();
                // Check if the target URL is linked on the page
                $isActive = str_contains($body, $backlink->target_url)
                    || str_contains($body, parse_url($backlink->target_url, PHP_URL_HOST));

                $status = $isActive ? 'active' : 'lost';
            }

            $backlink->update([
                'http_status' => $httpStatus,
                'is_active' => $isActive,
                'status' => $status,
                'last_seen_at' => $isActive ? now() : $backlink->last_seen_at,
            ]);

            return [
                'success' => true,
                'http_status' => $httpStatus,
                'is_active' => $isActive,
                'status' => $status,
            ];

        } catch (\Exception $e) {
            Log::warning("Backlink health check failed for {$backlink->source_url}: {$e->getMessage()}");

            $backlink->update([
                'status' => 'broken',
                'is_active' => false,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Take a daily snapshot of backlink metrics.
     */
    public function takeSnapshot(Project $project): BacklinkSnapshot
    {
        $today = now()->toDateString();

        $totalBacklinks = $project->backlinks()->count();
        $dofollowCount = $project->backlinks()->where('link_type', 'dofollow')->count();
        $nofollowCount = $project->backlinks()->where('link_type', 'nofollow')->count();
        $referringDomains = $project->backlinks()->distinct('source_domain')->count('source_domain');
        $newBacklinks = $project->backlinks()->whereDate('first_seen_at', $today)->count();
        $lostBacklinks = $project->backlinks()->where('status', 'lost')->whereDate('updated_at', $today)->count();
        $avgDa = $project->backlinks()->whereNotNull('domain_authority')->avg('domain_authority');

        return BacklinkSnapshot::updateOrCreate(
            [
                'project_id' => $project->id,
                'date' => $today,
            ],
            [
                'total_backlinks' => $totalBacklinks,
                'dofollow_count' => $dofollowCount,
                'nofollow_count' => $nofollowCount,
                'referring_domains' => $referringDomains,
                'new_backlinks' => $newBacklinks,
                'lost_backlinks' => $lostBacklinks,
                'avg_domain_authority' => $avgDa ? round($avgDa, 2) : null,
            ]
        );
    }

    /**
     * Get DA distribution buckets for charts.
     */
    public function getDaDistribution(Project $project): array
    {
        $buckets = [
            '0-10' => 0, '11-20' => 0, '21-30' => 0, '31-40' => 0, '41-50' => 0,
            '51-60' => 0, '61-70' => 0, '71-80' => 0, '81-90' => 0, '91-100' => 0,
        ];

        $backlinks = $project->backlinks()
            ->whereNotNull('domain_authority')
            ->select('domain_authority')
            ->get();

        foreach ($backlinks as $bl) {
            $da = $bl->domain_authority;
            $bucket = match (true) {
                $da <= 10 => '0-10',
                $da <= 20 => '11-20',
                $da <= 30 => '21-30',
                $da <= 40 => '31-40',
                $da <= 50 => '41-50',
                $da <= 60 => '51-60',
                $da <= 70 => '61-70',
                $da <= 80 => '71-80',
                $da <= 90 => '81-90',
                default => '91-100',
            };
            $buckets[$bucket]++;
        }

        return $buckets;
    }

    /**
     * Get status distribution for charts.
     */
    public function getStatusDistribution(Project $project): array
    {
        return $project->backlinks()
            ->select('status')
            ->selectRaw('COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }
}
