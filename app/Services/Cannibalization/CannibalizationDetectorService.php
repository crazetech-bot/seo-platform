<?php

namespace App\Services\Cannibalization;

use App\Models\CannibalizationProject;
use App\Models\CannibalizationGroup;
use App\Models\CannibalizationUrl;
use App\Services\SearchConsoleService;
use Illuminate\Support\Facades\Log;

class CannibalizationDetectorService
{
    public function __construct(private SearchConsoleService $gscService) {}

    /**
     * Detect keyword cannibalization from GSC data.
     */
    public function detect(CannibalizationProject $project): void
    {
        $user = $project->user;
        if (!$user->googleToken) {
            throw new \RuntimeException('Google account not connected. GSC data is required for cannibalization detection.');
        }

        $endDate = now()->subDay()->format('Y-m-d');
        $startDate = now()->subDays(90)->format('Y-m-d');

        $gscProperty = $project->gsc_property ?: $project->domain;

        // Fetch GSC data with query+page dimensions
        $data = $this->gscService->fetchAllSearchPerformanceByProperty(
            $user, $gscProperty, $startDate, $endDate, ['query', 'page']
        );

        // Group by query — find queries with 2+ distinct pages
        $queryPages = [];
        foreach ($data as $row) {
            $query = $row['query'] ?? '';
            $page = $row['page'] ?? '';
            if (!$query || !$page) continue;

            if (!isset($queryPages[$query])) {
                $queryPages[$query] = [];
            }
            $queryPages[$query][] = [
                'url' => $page,
                'clicks' => (int) ($row['clicks'] ?? 0),
                'impressions' => (int) ($row['impressions'] ?? 0),
                'position' => (float) ($row['position'] ?? 0),
                'ctr' => (float) ($row['ctr'] ?? 0),
            ];
        }

        // Clear old data
        $project->groups()->delete();

        $totalGroups = 0;
        $totalAffectedUrls = 0;

        foreach ($queryPages as $query => $pages) {
            // Deduplicate pages for same query
            $uniquePages = [];
            foreach ($pages as $page) {
                $key = $page['url'];
                if (!isset($uniquePages[$key])) {
                    $uniquePages[$key] = $page;
                } else {
                    // Aggregate
                    $uniquePages[$key]['clicks'] += $page['clicks'];
                    $uniquePages[$key]['impressions'] += $page['impressions'];
                }
            }
            $pages = array_values($uniquePages);

            if (count($pages) < 2) continue;

            // Calculate severity
            $severity = $this->calculateSeverity($pages);

            $totalClicks = array_sum(array_column($pages, 'clicks'));
            $totalImpressions = array_sum(array_column($pages, 'impressions'));
            $avgPosition = count($pages) > 0 ? array_sum(array_column($pages, 'position')) / count($pages) : null;

            $group = CannibalizationGroup::create([
                'cannibalization_project_id' => $project->id,
                'keyword' => mb_substr($query, 0, 500),
                'url_count' => count($pages),
                'total_clicks' => $totalClicks,
                'total_impressions' => $totalImpressions,
                'avg_position' => $avgPosition ? round($avgPosition, 2) : null,
                'severity' => $severity,
            ]);

            // Determine primary (most clicks, then most impressions)
            usort($pages, fn($a, $b) => $b['clicks'] <=> $a['clicks'] ?: $b['impressions'] <=> $a['impressions']);

            foreach ($pages as $i => $page) {
                CannibalizationUrl::create([
                    'cannibalization_group_id' => $group->id,
                    'url' => $page['url'],
                    'clicks' => $page['clicks'],
                    'impressions' => $page['impressions'],
                    'avg_position' => round($page['position'], 2),
                    'ctr' => round($page['ctr'], 4),
                    'is_primary' => $i === 0,
                ]);
            }

            $totalGroups++;
            $totalAffectedUrls += count($pages);
        }

        $project->update([
            'total_groups' => $totalGroups,
            'total_affected_urls' => $totalAffectedUrls,
        ]);
    }

    /**
     * Calculate severity based on page metrics distribution.
     */
    private function calculateSeverity(array $pages): string
    {
        $urlCount = count($pages);
        $positions = array_column($pages, 'position');
        $clicks = array_column($pages, 'clicks');
        $totalClicks = array_sum($clicks);
        $maxClicks = max($clicks);
        $positionRange = max($positions) - min($positions);

        // Critical: 3+ URLs, all with similar positions (within 5)
        if ($urlCount >= 3 && $positionRange < 5) {
            return 'critical';
        }

        // High: 2+ URLs both getting clicks, position delta < 10
        $pagesWithClicks = count(array_filter($clicks, fn($c) => $c > 0));
        if ($pagesWithClicks >= 2 && $positionRange < 10) {
            return 'high';
        }

        // Medium: 2+ URLs, one getting impressions but no clicks (wasting crawl budget)
        if ($urlCount >= 2 && $totalClicks > 0 && $pagesWithClicks === 1) {
            return 'medium';
        }

        // Low: 2+ URLs but one clearly dominant (>80% of clicks)
        return 'low';
    }
}
