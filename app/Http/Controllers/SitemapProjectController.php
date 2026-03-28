<?php

namespace App\Http\Controllers;

use App\Jobs\Sitemap\AnalyzeSitemapJob;
use App\Models\SitemapProject;
use App\Services\Sitemap\AiSitemapService;
use App\Services\Sitemap\CrawlComparisonService;
use App\Services\Sitemap\HealthScorerService;
use Illuminate\Http\Request;

class SitemapProjectController extends Controller
{
    public function index()
    {
        $projects = SitemapProject::where('user_id', auth()->id())
            ->withCount(['files', 'urls', 'issues' => fn($q) => $q->where('status', 'open')])
            ->latest()
            ->get();

        return view('sitemaps.index', compact('projects'));
    }

    public function create()
    {
        return view('sitemaps.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|url|max:255',
            'sitemap_url' => 'nullable|url|max:2048',
        ]);

        $project = SitemapProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => rtrim($validated['domain'], '/'),
            'sitemap_url' => $validated['sitemap_url'] ?? null,
            'status' => 'pending',
        ]);

        AnalyzeSitemapJob::dispatch($project);

        return redirect()->route('sitemaps.show', $project)
            ->with('success', 'Sitemap analysis started! This may take a few minutes.');
    }

    public function show(SitemapProject $sitemap, HealthScorerService $scorer, AiSitemapService $ai, CrawlComparisonService $comparison)
    {
        $this->authorizeProject($sitemap);

        $sitemap->loadCount([
            'files',
            'urls',
            'issues' => fn($q) => $q->where('status', 'open'),
            'crawlUrls',
        ]);

        // Category scores
        $categories = $scorer->calculateCategoryScores($sitemap);

        // Stats
        $brokenCount = $sitemap->crawlUrls()->broken()->count();
        $redirectedCount = $sitemap->crawlUrls()->redirected()->count();
        $noindexCount = $sitemap->crawlUrls()->nonIndexable()->count();

        // Venn data
        $vennData = $comparison->getVennData($sitemap);

        // Latest snapshot for trend
        $snapshots = $sitemap->snapshots()->orderBy('snapshot_at')->get();

        // AI recommendations
        $aiAnalysis = [];
        try {
            $aiAnalysis = $ai->analyzeStructure($sitemap);
        } catch (\Throwable $e) {}

        // Recent critical issues
        $criticalIssues = $sitemap->issues()
            ->where('status', 'open')
            ->where('severity', 'critical')
            ->limit(5)
            ->get();

        // Sitemap files summary
        $files = $sitemap->files()->withCount('urls')->get();

        return view('sitemaps.show', compact(
            'sitemap', 'categories', 'brokenCount', 'redirectedCount',
            'noindexCount', 'vennData', 'snapshots', 'aiAnalysis',
            'criticalIssues', 'files'
        ));
    }

    public function destroy(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);
        $sitemap->delete();

        return redirect()->route('sitemaps.index')
            ->with('success', 'Sitemap project deleted.');
    }

    private function authorizeProject(SitemapProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
