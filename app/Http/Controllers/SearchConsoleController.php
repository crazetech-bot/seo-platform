<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSearchPerformanceJob;
use App\Models\Project;
use App\Services\SearchConsoleService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SearchConsoleController extends Controller
{
    public function __construct(private SearchConsoleService $gscService) {}

    /**
     * GSC Performance on Search Results — fetches LIVE data from GSC API.
     * Uses single-dimension queries for accurate totals (no privacy filtering).
     */
    public function performance(Request $request, Project $project)
    {
        $days = (int) $request->get('days', 90);
        $days = in_array($days, [1, 7, 28, 90]) ? $days : 90;
        $tab = $request->get('tab', 'queries');
        $tab = in_array($tab, ['queries', 'pages', 'countries', 'devices', 'days']) ? $tab : 'queries';

        // GSC data has a 48-hour lag — shift date range back by 2 days
        $startDate = now()->subDays($days + 2)->toDateString();
        $endDate = now()->subDays(2)->toDateString();

        $user = auth()->user();
        $hasToken = $user->googleToken && $project->gsc_property;

        $summary = null;
        $dailyTrend = collect();
        $tabData = collect();
        $error = null;

        if ($hasToken) {
            try {
                // Cache key unique per project + period
                $cacheKey = "gsc_perf_{$project->id}_{$days}_{$tab}";
                $cacheTtl = 300; // 5 minutes

                // 1. Aggregate totals (no dimensions — true GSC totals)
                $summary = Cache::remember("gsc_summary_{$project->id}_{$days}", $cacheTtl, function () use ($user, $project, $startDate, $endDate) {
                    return $this->gscService->fetchAggregateTotals($user, $project, $startDate, $endDate);
                });

                // 2. Daily trend (date dimension only — accurate per-day)
                $dailyTrend = Cache::remember("gsc_daily_{$project->id}_{$days}", $cacheTtl, function () use ($user, $project, $startDate, $endDate) {
                    $rows = $this->gscService->fetchAllByDimension($user, $project, $startDate, $endDate, 'date');
                    // Sort by date
                    usort($rows, fn($a, $b) => strcmp($a['dimension'], $b['dimension']));
                    return collect($rows);
                });

                // 3. Tab data (single dimension — accurate per-dimension)
                $dimensionMap = [
                    'queries' => 'query',
                    'pages' => 'page',
                    'countries' => 'country',
                    'devices' => 'device',
                    'days' => 'date',
                ];

                $dimension = $dimensionMap[$tab];

                $allTabRows = Cache::remember("gsc_tab_{$project->id}_{$days}_{$tab}", $cacheTtl, function () use ($user, $project, $startDate, $endDate, $dimension) {
                    $rows = $this->gscService->fetchAllByDimension($user, $project, $startDate, $endDate, $dimension);
                    // Sort by clicks descending (date tab: sort by date desc)
                    if ($dimension === 'date') {
                        usort($rows, fn($a, $b) => strcmp($b['dimension'], $a['dimension']));
                    } else {
                        usort($rows, fn($a, $b) => $b['clicks'] <=> $a['clicks']);
                    }
                    return $rows;
                });

                // Manual pagination
                $perPage = 50;
                $page = (int) $request->get('page', 1);
                $offset = ($page - 1) * $perPage;
                $paginatedItems = array_slice($allTabRows, $offset, $perPage);

                $tabData = new LengthAwarePaginator(
                    collect($paginatedItems),
                    count($allTabRows),
                    $perPage,
                    $page,
                    ['path' => $request->url(), 'query' => $request->query()]
                );

            } catch (\Throwable $e) {
                Log::error('GSC Performance fetch failed', ['error' => $e->getMessage()]);
                $error = 'Failed to fetch GSC data: ' . $e->getMessage();
            }
        }

        $lastSync = $project->latestSync('gsc_performance');

        return view('search-console.performance', [
            'project' => $project,
            'currentProject' => $project,
            'days' => $days,
            'tab' => $tab,
            'summary' => $summary,
            'dailyTrend' => $dailyTrend,
            'tabData' => $tabData,
            'lastSync' => $lastSync,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'error' => $error,
        ]);
    }

    /**
     * Sync GSC data for a project (stores detailed multi-dimension data for keywords).
     */
    public function sync(Request $request, Project $project)
    {
        if (!$project->gsc_property) {
            return back()->with('warning', 'Please configure your GSC property first.');
        }

        $days = (int) $request->get('days', 90);
        $startDate = now()->subDays($days)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        SyncSearchPerformanceJob::dispatch($project, $startDate, $endDate);

        // Clear cache so fresh data shows after sync
        Cache::forget("gsc_summary_{$project->id}_{$days}");
        Cache::forget("gsc_daily_{$project->id}_{$days}");
        foreach (['queries', 'pages', 'countries', 'devices', 'days'] as $tab) {
            Cache::forget("gsc_tab_{$project->id}_{$days}_{$tab}");
        }

        return back()->with('success', "GSC data sync started for the last {$days} days.");
    }
}
