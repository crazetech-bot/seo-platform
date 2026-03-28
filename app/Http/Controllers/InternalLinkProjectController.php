<?php

namespace App\Http\Controllers;

use App\Jobs\InternalLinks\CrawlSiteLinksJob;
use App\Models\InternalLinkProject;
use Illuminate\Http\Request;

class InternalLinkProjectController extends Controller
{
    /**
     * List all internal link projects.
     */
    public function index()
    {
        $projects = InternalLinkProject::where('user_id', auth()->id())
            ->withCount(['pages', 'links', 'issues', 'opportunities'])
            ->latest()
            ->get();

        return view('internal-links.index', compact('projects'));
    }

    /**
     * Show create project form.
     */
    public function create()
    {
        return view('internal-links.create');
    }

    /**
     * Store a new project and dispatch crawl.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'max_pages' => 'required|integer|in:100,500,1000',
            'max_depth' => 'required|integer|between:1,5',
            'exclude_patterns' => 'nullable|string|max:5000',
        ]);

        $domain = strtolower(trim($validated['domain']));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');

        $project = InternalLinkProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => $domain,
            'max_pages' => $validated['max_pages'],
            'max_depth' => $validated['max_depth'],
            'exclude_patterns' => $validated['exclude_patterns'] ?? null,
            'status' => 'pending',
        ]);

        CrawlSiteLinksJob::dispatch($project);

        return redirect()->route('internal-links.show', $project)
            ->with('success', 'Project created! Crawling started in background.');
    }

    /**
     * Show project dashboard.
     */
    public function show(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $project = $internalLink;
        $project->loadCount(['pages', 'links', 'issues', 'opportunities']);

        $orphanCount = $project->pages()->where('is_orphan', true)->count();
        $sinkCount = $project->pages()->where('is_sink', true)->count();
        $brokenCount = $project->links()->where('is_broken', true)->count();
        $avgDepth = round($project->pages()->avg('depth_from_homepage') ?? 0, 1);

        // Health score from latest snapshot
        $latestSnapshot = $project->snapshots()->latest('recorded_at')->first();
        $linkScore = $latestSnapshot?->link_score ?? 0;

        // Issue breakdown
        $issueBreakdown = $project->issues()
            ->where('status', 'open')
            ->selectRaw('issue_type, severity, COUNT(*) as count')
            ->groupBy('issue_type', 'severity')
            ->get();

        // Depth distribution
        $depthDist = $project->pages()
            ->selectRaw('LEAST(depth_from_homepage, 6) as depth_level, COUNT(*) as count')
            ->groupBy('depth_level')
            ->orderBy('depth_level')
            ->pluck('count', 'depth_level')
            ->toArray();

        // Top opportunities
        $topOpportunities = $project->opportunities()
            ->where('status', 'pending')
            ->orderByDesc('relevance_score')
            ->take(5)
            ->get();

        // Recent critical issues
        $recentIssues = $project->issues()
            ->where('status', 'open')
            ->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')")
            ->take(5)
            ->get();

        // Snapshot trend
        $snapshots = $project->snapshots()
            ->orderBy('recorded_at')
            ->take(12)
            ->get();

        return view('internal-links.show', compact(
            'project', 'orphanCount', 'sinkCount', 'brokenCount', 'avgDepth',
            'linkScore', 'issueBreakdown', 'depthDist', 'topOpportunities',
            'recentIssues', 'snapshots'
        ));
    }

    /**
     * Get project status (for polling).
     */
    public function status(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        return response()->json([
            'status' => $internalLink->status,
            'pages_crawled' => $internalLink->pages_crawled,
            'links_found' => $internalLink->links_found,
            'error_message' => $internalLink->error_message,
        ]);
    }

    /**
     * Re-crawl a project.
     */
    public function refresh(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $internalLink->update([
            'status' => 'pending',
            'pages_crawled' => 0,
            'links_found' => 0,
            'error_message' => null,
        ]);

        CrawlSiteLinksJob::dispatch($internalLink);

        return redirect()->route('internal-links.show', $internalLink)
            ->with('success', 'Re-crawl started! This may take a few minutes.');
    }

    /**
     * Delete a project.
     */
    public function destroy(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $name = $internalLink->name;
        $internalLink->delete(); // Cascade will handle related records

        return redirect()->route('internal-links.index')
            ->with('success', "Project \"{$name}\" deleted.");
    }

    private function authorizeProject(InternalLinkProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
