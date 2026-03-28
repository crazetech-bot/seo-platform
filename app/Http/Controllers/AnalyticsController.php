<?php

namespace App\Http\Controllers;

use App\Jobs\SyncGA4DataJob;
use App\Models\AnalyticsData;
use App\Models\AnalyticsDeviceData;
use App\Models\AnalyticsTopPage;
use App\Models\AnalyticsTrafficSource;
use App\Models\Project;
use App\Services\GA4AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends Controller
{
    public function __construct(private GA4AnalyticsService $ga4Service) {}

    public function index(Request $request, Project $project)
    {
        $days = (int) $request->get('days', 30);
        $days = in_array($days, [7, 30, 90]) ? $days : 30;

        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();

        // Daily traffic trend
        $trafficTrend = AnalyticsData::where('project_id', $project->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date')
            ->get();

        // Summary stats
        $summary = [
            'sessions' => $trafficTrend->sum('sessions'),
            'users' => $trafficTrend->sum('users'),
            'page_views' => $trafficTrend->sum('page_views'),
            'bounce_rate' => $trafficTrend->count() > 0
                ? round($trafficTrend->avg('bounce_rate'), 1)
                : null,
            'avg_session_duration' => $trafficTrend->count() > 0
                ? round($trafficTrend->avg('avg_session_duration'), 1)
                : null,
            'conversions' => $trafficTrend->sum('conversions'),
        ];

        // Top pages
        $topPages = AnalyticsTopPage::where('project_id', $project->id)
            ->orderByDesc('sessions')
            ->limit(10)
            ->get();

        // Traffic sources
        $trafficSources = AnalyticsTrafficSource::where('project_id', $project->id)
            ->orderByDesc('sessions')
            ->limit(10)
            ->get();

        // Last sync info
        $lastSync = $project->latestSync('ga4');

        return view('analytics.index', [
            'project' => $project,
            'currentProject' => $project,
            'days' => $days,
            'summary' => $summary,
            'trafficTrend' => $trafficTrend,
            'topPages' => $topPages,
            'trafficSources' => $trafficSources,
            'lastSync' => $lastSync,
        ]);
    }

    /**
     * GA4 Reports Snapshot — fetches LIVE data from GA4 API per selected period.
     */
    public function snapshot(Request $request, Project $project)
    {
        $days = (int) $request->get('days', 28);
        $days = in_array($days, [7, 28, 90]) ? $days : 28;

        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();

        $user = auth()->user();
        $hasGA4 = $user->googleToken && $project->ga_property_id;

        $summary = [
            'active_users' => 0, 'new_users' => 0,
            'avg_engagement_time' => 0, 'event_count' => 0,
        ];
        $topPages = collect();
        $userSources = collect();
        $sessionSources = collect();
        $totalNewUsers = 0;
        $returningUsers = 0;
        $devices = collect();
        $trafficTrend = collect();
        $error = null;

        if ($hasGA4) {
            try {
                $cacheTtl = 300; // 5 minutes
                $propertyId = $project->ga_property_id;

                // 1. Summary totals (live from API)
                $summary = Cache::remember("ga4_summary_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    return $this->ga4Service->fetchSummaryTotals($user, $propertyId, $startDate, $endDate);
                });

                // 2. Daily traffic trend (live from API)
                $trafficTrend = Cache::remember("ga4_trend_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    $rows = $this->ga4Service->fetchTrafficData($user, $propertyId, $startDate, $endDate);
                    usort($rows, fn($a, $b) => strcmp($a['date'], $b['date']));
                    return collect($rows);
                });

                // 3. Top pages (live from API)
                $topPages = Cache::remember("ga4_pages_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    $rows = $this->ga4Service->fetchTopPages($user, $propertyId, $startDate, $endDate, 10);
                    return collect($rows);
                });

                // 4. Traffic sources (live from API)
                $allSources = Cache::remember("ga4_sources_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    return collect($this->ga4Service->fetchTrafficSources($user, $propertyId, $startDate, $endDate));
                });
                $userSources = $allSources->sortByDesc('users')->take(5)->values();
                $sessionSources = $allSources->sortByDesc('sessions')->take(5)->values();

                // 5. New vs Returning (live from API)
                $newVsReturning = Cache::remember("ga4_nvr_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    return $this->ga4Service->fetchNewVsReturning($user, $propertyId, $startDate, $endDate);
                });
                $totalNewUsers = 0;
                $returningUsers = 0;
                foreach ($newVsReturning as $row) {
                    if (($row['type'] ?? '') === 'new') {
                        $totalNewUsers = (int) ($row['active_users'] ?? 0);
                    } elseif (($row['type'] ?? '') === 'returning') {
                        $returningUsers = (int) ($row['active_users'] ?? 0);
                    }
                }

                // 6. Device data (live from API)
                $devices = Cache::remember("ga4_devices_{$project->id}_{$days}", $cacheTtl, function () use ($user, $propertyId, $startDate, $endDate) {
                    return collect($this->ga4Service->fetchDeviceData($user, $propertyId, $startDate, $endDate));
                });

            } catch (\Throwable $e) {
                Log::error('GA4 Snapshot fetch failed', ['error' => $e->getMessage()]);
                $error = 'Failed to fetch GA4 data: ' . $e->getMessage();
            }
        }

        $lastSync = $project->latestSync('ga4');

        return view('analytics.snapshot', [
            'project' => $project,
            'currentProject' => $project,
            'days' => $days,
            'summary' => $summary,
            'topPages' => $topPages,
            'userSources' => $userSources,
            'sessionSources' => $sessionSources,
            'totalNewUsers' => $totalNewUsers,
            'returningUsers' => $returningUsers,
            'devices' => $devices,
            'trafficTrend' => $trafficTrend,
            'lastSync' => $lastSync,
            'error' => $error,
        ]);
    }

    public function sync(Project $project)
    {
        if (!$project->ga_property_id) {
            return redirect()->route('analytics.settings', $project)
                ->with('warning', 'Please configure your GA4 property first.');
        }

        $startDate = now()->subDays(90)->toDateString();
        $endDate = now()->toDateString();

        SyncGA4DataJob::dispatchSync($project, $startDate, $endDate);

        // Clear cache for all periods (both snapshot live API and index DB data)
        foreach ([7, 28, 90] as $d) {
            Cache::forget("ga4_summary_{$project->id}_{$d}");
            Cache::forget("ga4_trend_{$project->id}_{$d}");
            Cache::forget("ga4_pages_{$project->id}_{$d}");
            Cache::forget("ga4_sources_{$project->id}_{$d}");
            Cache::forget("ga4_nvr_{$project->id}_{$d}");
            Cache::forget("ga4_devices_{$project->id}_{$d}");
        }

        return back()->with('success', 'GA4 data synced successfully.');
    }

    public function settings(Project $project)
    {
        $properties = [];
        $error = null;

        try {
            $user = auth()->user();
            if ($user->googleToken) {
                $properties = $this->ga4Service->listProperties($user);
            }
        } catch (\Throwable $e) {
            Log::error('Failed to list GA4 properties', ['error' => $e->getMessage()]);
            $error = 'Could not load GA4 properties. Please reconnect your Google account.';
        }

        return view('analytics.settings', [
            'project' => $project,
            'currentProject' => $project,
            'properties' => $properties,
            'error' => $error,
        ]);
    }

    public function saveSettings(Request $request, Project $project)
    {
        $request->validate([
            'ga_property_id' => 'required|string|max:50',
        ]);

        $project->update([
            'ga_property_id' => $request->input('ga_property_id'),
        ]);

        return redirect()->route('analytics.index', $project)
            ->with('success', 'GA4 property connected successfully.');
    }
}
