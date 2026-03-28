<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Keyword;
use App\Models\Backlink;
use App\Models\CrawlBatch;
use App\Models\SeoReport;
use App\Models\SiteSpeedResult;
use App\Models\RankTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $projects = Project::where('user_id', $user->id)
            ->active()
            ->withCount('keywords')
            ->get();

        $hasGoogleToken = $user->googleToken !== null;

        $projectIds = $projects->pluck('id');

        // Aggregate stats
        $totalKeywords = Keyword::whereIn('project_id', $projectIds)->count();
        $totalBacklinks = Backlink::whereIn('project_id', $projectIds)->where('is_active', true)->count();
        $totalPagesCrawled = CrawlBatch::whereIn('project_id', $projectIds)
            ->where('status', 'completed')
            ->sum('pages_crawled');
        $avgPosition = Keyword::whereIn('project_id', $projectIds)
            ->whereNotNull('avg_position')
            ->where('avg_position', '>', 0)
            ->avg('avg_position');

        // Latest crawl health score
        $latestCrawl = CrawlBatch::whereIn('project_id', $projectIds)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        // Recent reports
        $latestReport = SeoReport::where('user_id', $user->id)
            ->with('project')
            ->latest('updated_at')
            ->first();

        $reportsCount = SeoReport::where('user_id', $user->id)->count();
        $reportsReady = SeoReport::where('user_id', $user->id)->where('status', 'ready')->count();

        // Report section data for the latest report
        $latestReportSections = null;
        if ($latestReport && $latestReport->status === 'ready') {
            $latestReportSections = $latestReport->reportSections()
                ->orderBy('sort_order')
                ->get()
                ->map(function ($section) {
                    return [
                        'type' => $section->type,
                        'title' => $section->title,
                        'data' => json_decode($section->data_snapshot, true) ?? [],
                    ];
                });
        }

        // Speed stats
        $avgPerformance = SiteSpeedResult::whereIn('project_id', $projectIds)
            ->latest('tested_at')
            ->take(20)
            ->avg('performance_score');

        return view('dashboard.index', compact(
            'projects',
            'hasGoogleToken',
            'totalKeywords',
            'totalBacklinks',
            'totalPagesCrawled',
            'avgPosition',
            'latestCrawl',
            'latestReport',
            'reportsCount',
            'reportsReady',
            'latestReportSections',
            'avgPerformance',
        ));
    }
}
