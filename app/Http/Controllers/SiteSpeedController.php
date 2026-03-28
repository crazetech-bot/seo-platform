<?php

namespace App\Http\Controllers;

use App\Jobs\TestSinglePageSpeedJob;
use App\Jobs\TestSiteSpeedJob;
use App\Models\Project;
use App\Models\SiteSpeedPage;
use App\Models\SiteSpeedResult;
use App\Services\SiteSpeedService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SiteSpeedController extends Controller
{
    public function __construct(protected SiteSpeedService $siteSpeedService) {}

    /**
     * Dashboard — overview of site speed metrics.
     */
    public function index(Request $request, Project $project)
    {
        $strategy = $request->get('strategy', 'mobile');
        $strategy = in_array($strategy, ['mobile', 'desktop']) ? $strategy : 'mobile';

        $stats = $this->siteSpeedService->getDashboardStats($project, $strategy);
        $scoreTrend = $this->siteSpeedService->getScoreTrend($project, $strategy, 30);
        $cwvDistribution = $this->siteSpeedService->getCwvDistribution($project, $strategy);
        $latestResults = $this->siteSpeedService->getLatestResults($project, $strategy);
        $opportunities = $this->siteSpeedService->getOpportunitiesSummary($project, $strategy);
        $lastSync = $project->latestSync('site_speed');
        $pageCount = $project->siteSpeedPages()->active()->count();

        return view('site-speed.index', [
            'project' => $project,
            'currentProject' => $project,
            'strategy' => $strategy,
            'stats' => $stats,
            'scoreTrend' => $scoreTrend,
            'cwvDistribution' => $cwvDistribution,
            'latestResults' => $latestResults,
            'opportunities' => $opportunities,
            'lastSync' => $lastSync,
            'pageCount' => $pageCount,
        ]);
    }

    /**
     * All tested pages with scores.
     */
    public function pages(Request $request, Project $project)
    {
        $strategy = $request->get('strategy', 'mobile');
        $strategy = in_array($strategy, ['mobile', 'desktop']) ? $strategy : 'mobile';

        $results = $this->siteSpeedService->getLatestResults($project, $strategy);

        return view('site-speed.pages', [
            'project' => $project,
            'currentProject' => $project,
            'strategy' => $strategy,
            'results' => $results,
        ]);
    }

    /**
     * Single page detail — full breakdown.
     */
    public function show(Request $request, Project $project, string $url)
    {
        $url = urldecode($url);

        $history = $this->siteSpeedService->getPageHistory($project, $url, 90);

        // Get latest for each strategy
        $mobileResult = SiteSpeedResult::where('project_id', $project->id)
            ->forUrl($url)->mobile()->latest('tested_at')->first();
        $desktopResult = SiteSpeedResult::where('project_id', $project->id)
            ->forUrl($url)->desktop()->latest('tested_at')->first();

        $strategy = $request->get('strategy', 'mobile');
        $currentResult = $strategy === 'desktop' ? ($desktopResult ?? $mobileResult) : ($mobileResult ?? $desktopResult);

        return view('site-speed.show', [
            'project' => $project,
            'currentProject' => $project,
            'url' => $url,
            'currentResult' => $currentResult,
            'mobileResult' => $mobileResult,
            'desktopResult' => $desktopResult,
            'history' => $history,
            'strategy' => $strategy,
        ]);
    }

    /**
     * Test a single URL on demand (queued).
     */
    public function test(Request $request, Project $project)
    {
        $request->validate([
            'url' => 'required|url',
            'strategy' => 'nullable|in:mobile,desktop',
        ]);

        $url = $request->input('url');
        $strategy = $request->input('strategy', 'mobile');

        TestSinglePageSpeedJob::dispatch($project, $url, $strategy);

        return back()->with('success', "Speed test queued for {$url} ({$strategy}). Results will appear shortly.");
    }

    /**
     * Test all monitored pages (queued).
     */
    public function testAll(Project $project)
    {
        $count = $project->siteSpeedPages()->active()->count();

        if ($count === 0) {
            return back()->with('warning', 'No monitored pages. Add URLs first in Manage Pages.');
        }

        TestSiteSpeedJob::dispatch($project);

        return back()->with('success', "Site speed tests queued for {$count} pages (mobile + desktop).");
    }

    /**
     * Manage monitored pages.
     */
    public function manage(Project $project)
    {
        $pages = $project->siteSpeedPages()->orderBy('url')->get();

        return view('site-speed.manage', [
            'project' => $project,
            'currentProject' => $project,
            'pages' => $pages,
        ]);
    }

    /**
     * Add URLs to monitor.
     */
    public function addPages(Request $request, Project $project)
    {
        $request->validate([
            'urls' => 'required|string',
        ]);

        $urls = array_filter(
            array_map('trim', explode("\n", $request->input('urls')))
        );

        $added = 0;
        foreach ($urls as $url) {
            // Ensure URL has protocol
            if (!str_starts_with($url, 'http')) {
                $url = 'https://' . $url;
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            SiteSpeedPage::firstOrCreate(
                [
                    'project_id' => $project->id,
                    'url_hash' => hash('sha256', $url),
                ],
                [
                    'url' => $url,
                    'is_active' => true,
                ]
            );

            $added++;
        }

        return back()->with('success', "{$added} page(s) added to monitoring.");
    }

    /**
     * Remove monitored pages.
     */
    public function removePages(Request $request, Project $project)
    {
        $request->validate([
            'page_ids' => 'required|array',
            'page_ids.*' => 'integer|exists:site_speed_pages,id',
        ]);

        SiteSpeedPage::where('project_id', $project->id)
            ->whereIn('id', $request->input('page_ids'))
            ->delete();

        return back()->with('success', 'Selected pages removed from monitoring.');
    }
}
