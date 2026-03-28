<?php

namespace App\Http\Controllers;

use App\Jobs\SyncSearchPerformanceJob;
use App\Models\Keyword;
use App\Models\Project;
use App\Services\KeywordAnalysisService;
use Illuminate\Http\Request;

class KeywordController extends Controller
{
    public function __construct(private KeywordAnalysisService $analysisService) {}

    /**
     * Show keyword list for a project with filters.
     */
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $query = $project->keywords();

        // Filters
        if ($search = $request->get('search')) {
            $query->where('keyword', 'like', "%{$search}%");
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($positionMin = $request->get('position_min')) {
            $query->where('avg_position', '>=', $positionMin);
        }

        if ($positionMax = $request->get('position_max')) {
            $query->where('avg_position', '<=', $positionMax);
        }

        if ($minImpressions = $request->get('min_impressions')) {
            $query->where('total_impressions', '>=', $minImpressions);
        }

        // Sorting
        $sortBy = $request->get('sort', 'priority_score');
        $sortDir = $request->get('dir', 'desc');
        $allowedSorts = ['keyword', 'avg_position', 'total_clicks', 'total_impressions', 'avg_ctr', 'priority_score'];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        $keywords = $query->paginate(50)->withQueryString();

        // Stats
        $stats = [
            'total_keywords' => $project->keywords()->count(),
            'total_clicks' => $project->keywords()->sum('total_clicks'),
            'total_impressions' => $project->keywords()->sum('total_impressions'),
            'avg_position' => round($project->keywords()->avg('avg_position'), 1),
            'position_distribution' => $this->analysisService->getPositionDistribution($project),
        ];

        $lastSync = $project->latestSync('gsc_performance');

        return view('keywords.index', compact('project', 'keywords', 'stats', 'lastSync'));
    }

    /**
     * Show keyword opportunities (quick wins).
     */
    public function opportunities(Project $project)
    {
        $this->authorize('view', $project);

        $opportunities = $this->analysisService->getOpportunities($project);
        $trending = $this->analysisService->getTrendingKeywords($project);

        return view('keywords.opportunities', compact('project', 'opportunities', 'trending'));
    }

    /**
     * Trigger GSC data sync for a project.
     */
    public function sync(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $days = $request->get('days', 28);
        $startDate = now()->subDays($days)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        SyncSearchPerformanceJob::dispatch($project, $startDate, $endDate);

        return back()->with('success', "GSC data sync started for the last {$days} days. This may take a few minutes.");
    }

    /**
     * Update keyword status (select, ignore, etc.)
     */
    public function updateStatus(Request $request, Keyword $keyword)
    {
        $this->authorize('update', $keyword->project);

        $validated = $request->validate([
            'status' => 'required|in:discovered,selected,targeted,ignored',
        ]);

        $keyword->update($validated);

        return back()->with('success', "Keyword '{$keyword->keyword}' marked as {$validated['status']}.");
    }

    /**
     * Bulk update keyword statuses.
     */
    public function bulkUpdateStatus(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'keyword_ids' => 'required|array',
            'keyword_ids.*' => 'exists:keywords,id',
            'status' => 'required|in:discovered,selected,targeted,ignored',
        ]);

        Keyword::whereIn('id', $validated['keyword_ids'])
            ->where('project_id', $project->id)
            ->update(['status' => $validated['status']]);

        $count = count($validated['keyword_ids']);

        return back()->with('success', "{$count} keywords marked as {$validated['status']}.");
    }
}
