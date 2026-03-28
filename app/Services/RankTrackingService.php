<?php

namespace App\Services;

use App\Models\Keyword;
use App\Models\Project;
use App\Models\RankTracking;
use App\Models\RankTrackingConfig;
use App\Models\SearchPerformance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RankTrackingService
{
    /**
     * Track keywords using GSC data for a project.
     */
    public function trackKeywords(Project $project): int
    {
        $configs = RankTrackingConfig::where('project_id', $project->id)
            ->where('is_active', true)
            ->get();

        if ($configs->isEmpty()) {
            return 0;
        }

        $today = now()->toDateString();
        $tracked = 0;

        foreach ($configs as $config) {
            // Get latest position from search_performance data
            $latest = SearchPerformance::where('project_id', $project->id)
                ->whereRaw('LOWER(query) = ?', [strtolower($config->keyword_text)])
                ->orderBy('date', 'desc')
                ->first();

            $position = $latest ? round($latest->position) : null;
            $url = $latest?->page;

            // Get previous tracking entry
            $previous = RankTracking::where('project_id', $project->id)
                ->where('keyword_text', $config->keyword_text)
                ->where('search_engine', $config->search_engine)
                ->where('device', $config->device)
                ->where('country', $config->country)
                ->whereDate('tracked_at', '<', $today)
                ->orderBy('tracked_at', 'desc')
                ->first();

            $previousPosition = $previous?->position;
            $change = 0;

            if ($position && $previousPosition) {
                // Positive change = improved (went from higher number to lower)
                $change = $previousPosition - $position;
            }

            // Find keyword_id if exists
            $keyword = Keyword::where('project_id', $project->id)
                ->whereRaw('LOWER(keyword) = ?', [strtolower($config->keyword_text)])
                ->first();

            // Use whereDate for SQLite compatibility (avoids format mismatch)
            $existing = RankTracking::where('project_id', $project->id)
                ->where('keyword_text', $config->keyword_text)
                ->where('search_engine', $config->search_engine)
                ->where('device', $config->device)
                ->where('country', $config->country)
                ->whereDate('tracked_at', $today)
                ->first();

            $data = [
                'keyword_id' => $keyword?->id,
                'url' => $url,
                'position' => $position,
                'previous_position' => $previousPosition,
                'position_change' => $change,
                'search_volume' => $latest?->impressions,
            ];

            if ($existing) {
                $existing->update($data);
            } else {
                RankTracking::create(array_merge($data, [
                    'project_id' => $project->id,
                    'keyword_text' => $config->keyword_text,
                    'search_engine' => $config->search_engine,
                    'device' => $config->device,
                    'country' => $config->country,
                    'tracked_at' => $today,
                ]));
            }

            $tracked++;
        }

        return $tracked;
    }

    /**
     * Get position history for a keyword.
     */
    public function getPositionHistory(Project $project, string $keyword, int $days = 30): array
    {
        return RankTracking::where('project_id', $project->id)
            ->where('keyword_text', $keyword)
            ->whereDate('tracked_at', '>=', now()->subDays($days)->toDateString())
            ->orderBy('tracked_at')
            ->get()
            ->map(fn($r) => [
                'date' => $r->tracked_at->format('M d'),
                'position' => $r->position,
                'url' => $r->url,
            ])
            ->toArray();
    }

    /**
     * Get ranking summary for a date.
     */
    public function getRankingSummary(Project $project, ?string $date = null): array
    {
        $date = $date ?? now()->toDateString();

        $rankings = RankTracking::where('project_id', $project->id)
            ->forDate($date)
            ->get();

        return [
            'total' => $rankings->count(),
            'improved' => $rankings->where('position_change', '>', 0)->count(),
            'declined' => $rankings->where('position_change', '<', 0)->count(),
            'stable' => $rankings->where('position_change', 0)->whereNotNull('previous_position')->count(),
            'top3' => $rankings->where('position', '<=', 3)->count(),
            'top10' => $rankings->where('position', '<=', 10)->count(),
            'top20' => $rankings->where('position', '<=', 20)->count(),
            'avg_position' => $rankings->whereNotNull('position')->avg('position'),
        ];
    }

    /**
     * Get top movers (biggest position changes).
     */
    public function getTopMovers(Project $project, ?string $date = null, int $limit = 10): array
    {
        $date = $date ?? now()->toDateString();

        $gainers = RankTracking::where('project_id', $project->id)
            ->forDate($date)
            ->where('position_change', '>', 0)
            ->orderByDesc('position_change')
            ->limit($limit)
            ->get();

        $losers = RankTracking::where('project_id', $project->id)
            ->forDate($date)
            ->where('position_change', '<', 0)
            ->orderBy('position_change')
            ->limit($limit)
            ->get();

        return [
            'gainers' => $gainers,
            'losers' => $losers,
        ];
    }

    /**
     * Calculate visibility score for a date.
     * Position 1 = 100pts, 2 = 90pts, 3 = 80pts ... 10 = 10pts, >10 = 0pts
     */
    public function getVisibilityScore(Project $project, ?string $date = null): float
    {
        $date = $date ?? now()->toDateString();

        $rankings = RankTracking::where('project_id', $project->id)
            ->forDate($date)
            ->whereNotNull('position')
            ->where('position', '<=', 10)
            ->get();

        $score = 0;
        foreach ($rankings as $ranking) {
            $score += max(0, 110 - ($ranking->position * 10));
        }

        return round($score, 1);
    }

    /**
     * Get daily visibility scores for charting.
     */
    public function getVisibilityTrend(Project $project, int $days = 30): array
    {
        $dates = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $dates[$date] = 0;
        }

        $dailyScores = RankTracking::where('project_id', $project->id)
            ->whereDate('tracked_at', '>=', now()->subDays($days)->toDateString())
            ->whereNotNull('position')
            ->where('position', '<=', 10)
            ->select('tracked_at', 'position')
            ->get()
            ->groupBy(fn($r) => $r->tracked_at->toDateString());

        foreach ($dailyScores as $date => $rankings) {
            $score = 0;
            foreach ($rankings as $r) {
                $score += max(0, 110 - ($r->position * 10));
            }
            if (isset($dates[$date])) {
                $dates[$date] = round($score, 1);
            }
        }

        // Only return dates that have data
        $result = [];
        foreach ($dates as $date => $score) {
            $result[] = [
                'date' => \Carbon\Carbon::parse($date)->format('M d'),
                'score' => $score,
            ];
        }

        return $result;
    }

    /**
     * Get position distribution comparison between two dates.
     */
    public function getDistributionComparison(Project $project, ?string $date1 = null, ?string $date2 = null): array
    {
        $date1 = $date1 ?? now()->subDays(7)->toDateString();
        $date2 = $date2 ?? now()->toDateString();

        $buckets = ['1-3' => 0, '4-10' => 0, '11-20' => 0, '21-50' => 0, '51+' => 0];

        $getBuckets = function ($date) use ($project) {
            $b = ['1-3' => 0, '4-10' => 0, '11-20' => 0, '21-50' => 0, '51+' => 0];
            $rankings = RankTracking::where('project_id', $project->id)
                ->forDate($date)
                ->whereNotNull('position')
                ->get();

            foreach ($rankings as $r) {
                match (true) {
                    $r->position <= 3 => $b['1-3']++,
                    $r->position <= 10 => $b['4-10']++,
                    $r->position <= 20 => $b['11-20']++,
                    $r->position <= 50 => $b['21-50']++,
                    default => $b['51+']++,
                };
            }
            return $b;
        };

        return [
            'previous' => $getBuckets($date1),
            'current' => $getBuckets($date2),
            'labels' => array_keys($buckets),
        ];
    }

    /**
     * Add keywords to tracking.
     */
    public function addKeywordsToTracking(Project $project, array $keywords, string $searchEngine = 'google', string $device = 'desktop', string $country = 'US'): int
    {
        $added = 0;

        foreach ($keywords as $keyword) {
            $keyword = trim($keyword);
            if (empty($keyword)) continue;

            RankTrackingConfig::firstOrCreate(
                [
                    'project_id' => $project->id,
                    'keyword_text' => $keyword,
                    'search_engine' => $searchEngine,
                    'device' => $device,
                    'country' => $country,
                ],
                ['is_active' => true]
            );
            $added++;
        }

        return $added;
    }

    /**
     * Remove keywords from tracking.
     */
    public function removeFromTracking(Project $project, array $configIds): int
    {
        return RankTrackingConfig::where('project_id', $project->id)
            ->whereIn('id', $configIds)
            ->delete();
    }

    /**
     * Get latest rankings for all tracked keywords.
     */
    public function getLatestRankings(Project $project): \Illuminate\Support\Collection
    {
        // Get the most recent tracked_at date
        $latestDate = RankTracking::where('project_id', $project->id)
            ->max('tracked_at');

        if (!$latestDate) {
            return collect();
        }

        return RankTracking::where('project_id', $project->id)
            ->whereDate('tracked_at', $latestDate)
            ->orderBy('position')
            ->get();
    }
}
