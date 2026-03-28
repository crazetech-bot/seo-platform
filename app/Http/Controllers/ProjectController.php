<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Keyword;
use App\Models\Backlink;
use App\Models\CrawlBatch;
use App\Models\SeoReport;
use App\Models\SiteSpeedResult;
use App\Models\RankTracking;
use App\Services\SearchConsoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    public function __construct(private SearchConsoleService $gscService) {}

    public function create()
    {
        $user = Auth::user();

        $properties = [];
        if ($user->googleToken) {
            try {
                $properties = $this->gscService->listProperties($user);
            } catch (\Exception $e) {
                session()->flash('warning', 'Could not fetch GSC properties: ' . $e->getMessage());
            }
        }

        return view('dashboard.projects.create', compact('properties'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'gsc_property' => 'nullable|string|max:500',
            'ga_property_id' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $project = Auth::user()->projects()->create($validated);

        return redirect()->route('projects.show', $project)
            ->with('success', 'Project created! Start syncing keyword data.');
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);
        $user = Auth::user();

        // Keywords
        $totalKeywords = Keyword::where('project_id', $project->id)->count();
        $avgPosition = Keyword::where('project_id', $project->id)
            ->whereNotNull('avg_position')
            ->where('avg_position', '>', 0)
            ->avg('avg_position');
        $totalClicks = Keyword::where('project_id', $project->id)->sum('total_clicks');
        $totalImpressions = Keyword::where('project_id', $project->id)->sum('total_impressions');
        $topKeywords = Keyword::where('project_id', $project->id)
            ->orderByDesc('total_impressions')
            ->take(10)
            ->get(['keyword', 'search_volume', 'avg_position', 'total_clicks', 'total_impressions']);

        // Backlinks
        $totalBacklinks = Backlink::where('project_id', $project->id)->count();
        $activeBacklinks = Backlink::where('project_id', $project->id)->where('is_active', true)->count();
        $avgDa = Backlink::where('project_id', $project->id)->where('is_active', true)->avg('domain_authority');

        // Latest crawl
        $latestCrawl = CrawlBatch::where('project_id', $project->id)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        // Speed
        $speedResults = SiteSpeedResult::where('project_id', $project->id)
            ->latest('tested_at')
            ->take(10)
            ->get();
        $avgPerformance = $speedResults->avg('performance_score');

        // Rank tracking
        $rankCount = RankTracking::where('project_id', $project->id)->distinct('keyword_id')->count('keyword_id');

        // Latest report for THIS project
        $latestReport = SeoReport::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->with('reportSections')
            ->latest('updated_at')
            ->first();

        $latestReportSections = null;
        if ($latestReport && $latestReport->status === 'ready') {
            $latestReportSections = $latestReport->reportSections()
                ->orderBy('sort_order')
                ->get()
                ->map(fn($s) => [
                    'type' => $s->type,
                    'title' => $s->title,
                    'data' => json_decode($s->data_snapshot, true) ?? [],
                ]);
        }

        $reportsCount = SeoReport::where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->count();

        return view('dashboard.projects.show', compact(
            'project',
            'totalKeywords',
            'avgPosition',
            'totalClicks',
            'totalImpressions',
            'topKeywords',
            'totalBacklinks',
            'activeBacklinks',
            'avgDa',
            'latestCrawl',
            'speedResults',
            'avgPerformance',
            'rankCount',
            'latestReport',
            'latestReportSections',
            'reportsCount',
        ));
    }
}
