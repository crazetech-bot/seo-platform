<?php

namespace App\Http\Controllers;

use App\Jobs\TrackKeywordRankingsJob;
use App\Models\Project;
use App\Models\RankTracking;
use App\Services\RankTrackingService;
use Illuminate\Http\Request;

class RankTrackingController extends Controller
{
    public function __construct(
        protected RankTrackingService $rankTrackingService,
    ) {}

    /**
     * Dashboard: visibility trend, distribution, top movers, summary.
     */
    public function index(Project $project)
    {
        $this->authorize('view', $project);

        $latestDate = RankTracking::where('project_id', $project->id)->max('tracked_at');

        $summary = $this->rankTrackingService->getRankingSummary($project, $latestDate);
        $visibilityTrend = $this->rankTrackingService->getVisibilityTrend($project, 30);
        $visibilityScore = $this->rankTrackingService->getVisibilityScore($project, $latestDate);
        $distribution = $this->rankTrackingService->getDistributionComparison($project);
        $movers = $this->rankTrackingService->getTopMovers($project, $latestDate, 5);
        $configCount = $project->rankTrackingConfigs()->where('is_active', true)->count();

        return view('rankings.index', compact(
            'project', 'summary', 'visibilityTrend', 'visibilityScore',
            'distribution', 'movers', 'configCount', 'latestDate'
        ));
    }

    /**
     * Full keyword ranking table with position changes.
     */
    public function history(Project $project)
    {
        $this->authorize('view', $project);

        $rankings = $this->rankTrackingService->getLatestRankings($project);

        return view('rankings.history', compact('project', 'rankings'));
    }

    /**
     * Single keyword position history chart.
     */
    public function keyword(Project $project, string $keyword)
    {
        $this->authorize('view', $project);

        $keyword = urldecode($keyword);
        $history = $this->rankTrackingService->getPositionHistory($project, $keyword, 60);

        $latest = RankTracking::where('project_id', $project->id)
            ->where('keyword_text', $keyword)
            ->orderByDesc('tracked_at')
            ->first();

        return view('rankings.keyword', compact('project', 'keyword', 'history', 'latest'));
    }

    /**
     * Manage tracked keywords.
     */
    public function manage(Project $project)
    {
        $this->authorize('view', $project);

        $configs = $project->rankTrackingConfigs()->orderBy('keyword_text')->get();

        // Get available keywords from Module 1 that aren't tracked yet
        $trackedKeywords = $configs->pluck('keyword_text')->map(fn($k) => strtolower($k))->toArray();
        $availableKeywords = $project->keywords()
            ->whereNotIn('keyword', $trackedKeywords)
            ->orderBy('keyword')
            ->limit(100)
            ->get();

        return view('rankings.manage', compact('project', 'configs', 'availableKeywords'));
    }

    /**
     * Add keywords to tracking.
     */
    public function addKeywords(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'keywords' => 'required|string',
            'search_engine' => 'nullable|in:google,bing',
            'device' => 'nullable|in:desktop,mobile,tablet',
            'country' => 'nullable|string|max:5',
        ]);

        $keywords = array_filter(array_map('trim', preg_split('/[\n,]+/', $validated['keywords'])));

        if (empty($keywords)) {
            return redirect()->route('rankings.manage', $project)
                ->with('error', 'No valid keywords provided.');
        }

        $added = $this->rankTrackingService->addKeywordsToTracking(
            $project,
            $keywords,
            $validated['search_engine'] ?? 'google',
            $validated['device'] ?? 'desktop',
            $validated['country'] ?? 'MY',
        );

        $redirectTo = $request->input('redirect_back');
        if ($redirectTo) {
            return redirect($redirectTo)->with('success', "{$added} keywords added to rank tracking.");
        }

        return redirect()->route('rankings.manage', $project)
            ->with('success', "{$added} keywords added to tracking.");
    }

    /**
     * Remove keywords from tracking.
     */
    public function removeKeywords(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'config_ids' => 'required|array',
            'config_ids.*' => 'integer|exists:rank_tracking_configs,id',
        ]);

        $removed = $this->rankTrackingService->removeFromTracking($project, $validated['config_ids']);

        return redirect()->route('rankings.manage', $project)
            ->with('success', "{$removed} keywords removed from tracking.");
    }

    /**
     * Run tracking synchronously.
     */
    public function track(Project $project)
    {
        $this->authorize('update', $project);

        $configCount = $project->rankTrackingConfigs()->where('is_active', true)->count();

        if ($configCount === 0) {
            return redirect()->route('rankings.index', $project)
                ->with('warning', 'No active keywords to track. Add keywords first.');
        }

        $tracked = $this->rankTrackingService->trackKeywords($project);

        return redirect()->route('rankings.index', $project)
            ->with('success', "Tracked positions for {$tracked} keywords.");
    }
}
