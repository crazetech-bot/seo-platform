<?php

namespace App\Http\Controllers;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Models\Project;
use App\Models\SeoIssue;
use App\Jobs\CrawlSiteJob;
use App\Jobs\CrawlSinglePageJob;
use App\Services\AiReadinessService;
use App\Services\HealthScoreService;
use App\Services\OnPageAnalyzerService;
use App\Services\RoadmapService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    // ── Crawl Management ──

    /**
     * Show crawl history and start new crawl.
     */
    public function crawls(Project $project)
    {
        $this->authorize('view', $project);

        $crawls = $project->crawlBatches()
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('audits.crawls', compact('project', 'crawls'));
    }

    /**
     * Start a new site crawl.
     */
    public function startCrawl(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'crawl_type' => 'required|in:full,single_page,sitemap',
            'max_pages' => 'nullable|integer|min:1|max:500',
            'max_depth' => 'nullable|integer|min:1|max:10',
            'url' => 'nullable|url|required_if:crawl_type,single_page',
        ]);

        // Check if there's already a running crawl
        $runningCrawl = $project->crawlBatches()
            ->whereIn('status', ['pending', 'running'])
            ->first();

        if ($runningCrawl) {
            return back()->with('error', 'A crawl is already in progress. Please wait for it to finish.');
        }

        $batch = CrawlBatch::create([
            'project_id' => $project->id,
            'user_id' => auth()->id(),
            'crawl_type' => $validated['crawl_type'],
            'max_pages' => $validated['max_pages'] ?? 100,
            'max_depth' => $validated['max_depth'] ?? 5,
        ]);

        if ($validated['crawl_type'] === 'single_page') {
            CrawlSinglePageJob::dispatch($batch, $validated['url']);
        } else {
            CrawlSiteJob::dispatch($batch);
        }

        return redirect()->route('projects.audits.crawl-status', [$project, $batch])
            ->with('success', 'Crawl started! This may take a few minutes.');
    }

    /**
     * Show crawl progress/status.
     */
    public function crawlStatus(Project $project, CrawlBatch $batch)
    {
        $this->authorize('view', $project);

        $batch->load('pageAudits');

        return view('audits.crawl-status', compact('project', 'batch'));
    }

    // ── Audit Results ──

    /**
     * Overview dashboard for all page audits.
     */
    public function index(Project $project, Request $request)
    {
        $this->authorize('view', $project);

        $query = PageAudit::forProject($project->id)
            ->whereNotNull('audited_at');

        // Filters
        if ($request->filled('score_max')) {
            $query->where('seo_score', '<=', $request->score_max);
        }
        if ($request->filled('has_critical')) {
            $query->withCriticalIssues();
        }
        if ($request->filled('search')) {
            $query->where('url', 'like', '%' . $request->search . '%');
        }

        // Sort
        $sortField = $request->get('sort', 'seo_score');
        $sortDir = $request->get('dir', 'asc');
        $query->orderBy($sortField, $sortDir);

        $audits = $query->paginate(25)->withQueryString();

        // Summary stats
        $analyzer = new OnPageAnalyzerService();
        $summary = $analyzer->getProjectSummary($project->id);

        // Score distribution
        $distribution = PageAudit::forProject($project->id)
            ->whereNotNull('seo_score')
            ->selectRaw("
                COUNT(CASE WHEN seo_score >= 90 THEN 1 END) as grade_a,
                COUNT(CASE WHEN seo_score >= 80 AND seo_score < 90 THEN 1 END) as grade_b,
                COUNT(CASE WHEN seo_score >= 60 AND seo_score < 80 THEN 1 END) as grade_c,
                COUNT(CASE WHEN seo_score >= 40 AND seo_score < 60 THEN 1 END) as grade_d,
                COUNT(CASE WHEN seo_score < 40 THEN 1 END) as grade_f,
                AVG(seo_score) as avg_score
            ")
            ->first();

        // Latest crawl batch for health score
        $latestBatch = $project->crawlBatches()
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();

        $healthScore = null;
        $healthBreakdown = [];
        $avgAiReadiness = null;

        if ($latestBatch) {
            $healthScoreService = app(HealthScoreService::class);
            $healthScore = $latestBatch->health_score;
            $healthBreakdown = $healthScoreService->getBreakdown($latestBatch);
            $avgAiReadiness = $latestBatch->avg_ai_readiness_score;
        }

        return view('audits.index', compact(
            'project', 'audits', 'summary', 'distribution',
            'latestBatch', 'healthScore', 'healthBreakdown', 'avgAiReadiness'
        ));
    }

    /**
     * Show detailed audit for a single page.
     */
    public function show(Project $project, PageAudit $audit)
    {
        $this->authorize('view', $project);

        $audit->load(['issues' => function ($q) {
            $q->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 WHEN 'info' THEN 3 ELSE 4 END")
                ->orderByDesc('impact_score');
        }]);

        // Group issues by category
        $issuesByCategory = $audit->issues->groupBy('category');

        // Get keyword data for this URL from Module 1
        $keywords = $project->keywords()
            ->where('page_url', 'like', '%' . parse_url($audit->url, PHP_URL_PATH) . '%')
            ->orderByDesc('priority_score')
            ->take(10)
            ->get();

        // AI readiness breakdown
        $aiReadinessService = app(AiReadinessService::class);
        $aiBreakdown = $aiReadinessService->getBreakdown($audit);
        $aiRating = $aiReadinessService->getRating($audit->ai_readiness_score ?? 0);

        // Duplicate content check
        $duplicates = [];
        if ($audit->content_hash) {
            $duplicates = PageAudit::where('project_id', $project->id)
                ->where('content_hash', $audit->content_hash)
                ->where('id', '!=', $audit->id)
                ->pluck('url')
                ->toArray();
        }

        return view('audits.show', compact(
            'project', 'audit', 'issuesByCategory', 'keywords',
            'aiBreakdown', 'aiRating', 'duplicates'
        ));
    }

    // ── Issue Management ──

    /**
     * List all issues across the project.
     */
    public function issues(Project $project, Request $request)
    {
        $this->authorize('view', $project);

        $query = SeoIssue::where('project_id', $project->id);

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('batch')) {
            $query->where('crawl_batch_id', $request->batch);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', 'open'); // Default to open issues
        }

        $issues = $query->with('pageAudit:id,url,seo_score')
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 WHEN 'info' THEN 3 ELSE 4 END")
            ->orderByDesc('impact_score')
            ->paginate(30)
            ->withQueryString();

        // Category counts for filter badges
        $categoryCounts = SeoIssue::where('project_id', $project->id)
            ->where('status', 'open')
            ->selectRaw('category, COUNT(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category');

        // Crawl batches for filter dropdown
        $batches = $project->crawlBatches()
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->get(['id', 'created_at', 'pages_crawled']);

        // Latest batch for export button
        $latestBatch = $batches->first();

        return view('audits.issues', compact('project', 'issues', 'categoryCounts', 'batches', 'latestBatch'));
    }

    /**
     * Update issue status (fixed, ignored, false positive).
     */
    public function updateIssue(Request $request, Project $project, SeoIssue $issue)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'status' => 'required|in:open,fixed,ignored,false_positive',
        ]);

        $issue->update([
            'status' => $validated['status'],
            'fixed_at' => $validated['status'] === 'fixed' ? now() : null,
        ]);

        return back()->with('success', 'Issue status updated.');
    }

    /**
     * Bulk update issue statuses.
     */
    public function bulkUpdateIssues(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'issue_ids' => 'required|array',
            'issue_ids.*' => 'exists:seo_issues,id',
            'status' => 'required|in:open,fixed,ignored,false_positive',
        ]);

        SeoIssue::where('project_id', $project->id)
            ->whereIn('id', $validated['issue_ids'])
            ->update([
                'status' => $validated['status'],
                'fixed_at' => $validated['status'] === 'fixed' ? now() : null,
            ]);

        return back()->with('success', count($validated['issue_ids']) . ' issues updated.');
    }

    // ── AJAX Crawl Progress ──

    /**
     * JSON endpoint for AJAX polling during crawl.
     */
    public function crawlProgress(Project $project)
    {
        $this->authorize('view', $project);

        $batch = $project->crawlBatches()
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$batch) {
            return response()->json(['status' => 'none']);
        }

        return response()->json([
            'status' => $batch->status,
            'pages_crawled' => $batch->pages_crawled,
            'pages_discovered' => $batch->pages_discovered,
            'pages_failed' => $batch->pages_failed,
            'health_score' => $batch->health_score,
            'percent' => $batch->progress(),
            'started_at' => $batch->started_at?->toIso8601String(),
            'completed_at' => $batch->completed_at?->toIso8601String(),
        ]);
    }

    // ── Roadmap ──

    /**
     * Show prioritized fix roadmap.
     */
    public function roadmap(Project $project)
    {
        $this->authorize('view', $project);

        $latestBatch = $project->crawlBatches()
            ->where('status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->first();

        if (!$latestBatch) {
            return view('audits.roadmap', compact('project'))
                ->with('noBatch', true);
        }

        $roadmapService = app(RoadmapService::class);
        $priorityGroups = $roadmapService->groupByPriority($latestBatch);
        $quickWins = $roadmapService->getQuickWins($latestBatch, 5);
        $impactSummary = $roadmapService->getImpactSummary($latestBatch);

        return view('audits.roadmap', compact(
            'project', 'latestBatch', 'priorityGroups', 'quickWins', 'impactSummary'
        ));
    }

    // ── CSV Export ──

    /**
     * Export issues for a crawl batch as CSV.
     */
    public function exportCsv(Project $project, CrawlBatch $batch): StreamedResponse
    {
        $this->authorize('view', $project);

        $filename = "audit-issues-{$project->domain}-{$batch->id}.csv";

        return response()->streamDownload(function () use ($batch) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, [
                'URL', 'Issue Code', 'Severity', 'Category',
                'Title', 'Description', 'Recommendation',
                'Impact Score', 'Status',
            ]);

            // Data rows
            SeoIssue::where('crawl_batch_id', $batch->id)
                ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 WHEN 'info' THEN 3 ELSE 4 END")
                ->orderByDesc('impact_score')
                ->chunk(100, function ($issues) use ($handle) {
                    foreach ($issues as $issue) {
                        fputcsv($handle, [
                            $issue->url,
                            $issue->issue_code,
                            $issue->severity,
                            $issue->category,
                            $issue->title,
                            $issue->description,
                            $issue->recommendation,
                            $issue->impact_score,
                            $issue->status,
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
