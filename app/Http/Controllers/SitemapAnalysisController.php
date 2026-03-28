<?php

namespace App\Http\Controllers;

use App\Jobs\Sitemap\AnalyzeSitemapJob;
use App\Models\SitemapProject;
use App\Services\Sitemap\CrawlComparisonService;
use Illuminate\Http\Request;

class SitemapAnalysisController extends Controller
{
    public function files(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);

        $files = $sitemap->files()
            ->withCount(['urls', 'children', 'issues'])
            ->orderBy('type')
            ->orderBy('url')
            ->get();

        return view('sitemaps.files', compact('sitemap', 'files'));
    }

    public function urls(SitemapProject $sitemap, Request $request)
    {
        $this->authorizeProject($sitemap);

        $query = $sitemap->urls()->with(['file', 'crawlUrl']);

        // Filters
        if ($request->filled('file_id')) {
            $query->where('sitemap_file_id', $request->file_id);
        }

        if ($request->filled('status')) {
            $status = $request->status;
            $query->whereHas('crawlUrl', function ($q) use ($status) {
                match ($status) {
                    'healthy' => $q->healthy(),
                    'broken' => $q->broken(),
                    'redirected' => $q->redirected(),
                    'noindex' => $q->nonIndexable(),
                    'blocked' => $q->where('is_blocked_by_robots', true),
                    'soft_404' => $q->soft404(),
                    default => null,
                };
            });
        }

        if ($request->filled('lastmod')) {
            if ($request->lastmod === 'missing') {
                $query->whereNull('lastmod');
            } else {
                $query->whereNotNull('lastmod');
            }
        }

        if ($request->filled('search')) {
            $query->where('url', 'like', '%' . $request->search . '%');
        }

        $urls = $query->paginate(50)->appends($request->query());

        $files = $sitemap->files()->pluck('url', 'id');

        // Stats
        $totalUrls = $sitemap->urls()->count();
        $healthyCount = $sitemap->crawlUrls()->healthy()->count();
        $brokenCount = $sitemap->crawlUrls()->broken()->count();
        $redirectedCount = $sitemap->crawlUrls()->redirected()->count();
        $noindexCount = $sitemap->crawlUrls()->nonIndexable()->count();

        return view('sitemaps.urls', compact(
            'sitemap', 'urls', 'files', 'totalUrls',
            'healthyCount', 'brokenCount', 'redirectedCount', 'noindexCount'
        ));
    }

    public function issues(SitemapProject $sitemap, Request $request)
    {
        $this->authorizeProject($sitemap);

        $query = $sitemap->issues();

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('type')) {
            $query->where('issue_type', $request->type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'open');
        }

        $issues = $query->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')")
            ->paginate(50)
            ->appends($request->query());

        // Stats
        $criticalCount = $sitemap->issues()->open()->critical()->count();
        $warningCount = $sitemap->issues()->open()->warnings()->count();
        $infoCount = $sitemap->issues()->open()->where('severity', 'info')->count();
        $fixedCount = $sitemap->issues()->where('status', 'fixed')->count();

        // Issue types for filter
        $issueTypes = $sitemap->issues()->distinct('issue_type')->pluck('issue_type');

        return view('sitemaps.issues', compact(
            'sitemap', 'issues', 'criticalCount', 'warningCount',
            'infoCount', 'fixedCount', 'issueTypes'
        ));
    }

    public function updateIssue(SitemapProject $sitemap, $issueId, Request $request)
    {
        $this->authorizeProject($sitemap);

        $issue = $sitemap->issues()->findOrFail($issueId);
        $issue->update(['status' => $request->input('status', 'fixed')]);

        $sitemap->update([
            'total_issues' => $sitemap->issues()->open()->count(),
        ]);

        return back()->with('success', 'Issue updated.');
    }

    public function missing(SitemapProject $sitemap, CrawlComparisonService $comparison)
    {
        $this->authorizeProject($sitemap);

        $missingUrls = $comparison->getMissingFromSitemap($sitemap);

        // Group by priority
        $highPriority = $missingUrls->filter(fn($u) => $u->gsc_clicks > 0);
        $mediumPriority = $missingUrls->filter(fn($u) => $u->gsc_clicks === 0 && $u->gsc_impressions > 0);
        $lowPriority = $missingUrls->filter(fn($u) => $u->gsc_impressions === 0);

        return view('sitemaps.missing', compact('sitemap', 'highPriority', 'mediumPriority', 'lowPriority'));
    }

    public function orphaned(SitemapProject $sitemap, CrawlComparisonService $comparison)
    {
        $this->authorizeProject($sitemap);

        // Get orphaned URLs with their crawl validation data
        $brokenUrls = $sitemap->crawlUrls()->broken()->get();
        $redirectedUrls = $sitemap->crawlUrls()->redirected()->get();
        $noindexUrls = $sitemap->crawlUrls()->nonIndexable()->get();
        $blockedUrls = $sitemap->crawlUrls()->where('is_blocked_by_robots', true)->get();

        return view('sitemaps.orphaned', compact('sitemap', 'brokenUrls', 'redirectedUrls', 'noindexUrls', 'blockedUrls'));
    }

    public function comparison(SitemapProject $sitemap, CrawlComparisonService $comparison)
    {
        $this->authorizeProject($sitemap);

        $vennData = $comparison->getVennData($sitemap);

        // Get URLs by classification
        $classifications = $sitemap->gscComparisons()
            ->selectRaw('classification, COUNT(*) as count')
            ->groupBy('classification')
            ->pluck('count', 'classification')
            ->toArray();

        return view('sitemaps.comparison', compact('sitemap', 'vennData', 'classifications'));
    }

    public function gsc(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);

        $gscUrls = $sitemap->gscComparisons()
            ->where('in_gsc', true)
            ->orderByDesc('gsc_impressions')
            ->paginate(50);

        $totalInGsc = $sitemap->gscComparisons()->where('in_gsc', true)->count();
        $inBoth = $sitemap->gscComparisons()->where('in_gsc', true)->where('in_sitemap', true)->count();
        $gscOnly = $sitemap->gscComparisons()->inGscOnly()->count();

        return view('sitemaps.gsc', compact('sitemap', 'gscUrls', 'totalInGsc', 'inBoth', 'gscOnly'));
    }

    public function refresh(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);

        // Clear old data
        $sitemap->issues()->delete();
        $sitemap->crawlUrls()->delete();
        $sitemap->gscComparisons()->delete();
        $sitemap->files()->delete();
        $sitemap->urls()->delete();

        $sitemap->update(['status' => 'pending', 'error_message' => null]);
        AnalyzeSitemapJob::dispatch($sitemap);

        return redirect()->route('sitemaps.show', $sitemap)
            ->with('success', 'Re-analysis started!');
    }

    public function status(SitemapProject $sitemap)
    {
        $this->authorizeProject($sitemap);

        return response()->json([
            'status' => $sitemap->status,
            'total_files' => $sitemap->total_files,
            'total_urls' => $sitemap->total_urls,
            'total_issues' => $sitemap->total_issues,
            'health_score' => $sitemap->health_score,
            'error_message' => $sitemap->error_message,
        ]);
    }

    private function authorizeProject(SitemapProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
