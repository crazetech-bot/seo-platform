<?php

namespace App\Http\Controllers;

use App\Models\InternalLink;
use App\Models\InternalLinkIssue;
use App\Models\InternalLinkOpportunity;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use App\Services\InternalLinks\LinkGraphService;
use Illuminate\Http\Request;

class InternalLinkAnalysisController extends Controller
{
    /**
     * Pages table with link counts.
     */
    public function pages(Request $request, InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $query = InternalLinkPage::where('project_id', $internalLink->id);

        // Filters
        if ($request->get('filter') === 'orphans') {
            $query->where('is_orphan', true);
        } elseif ($request->get('filter') === 'sinks') {
            $query->where('is_sink', true);
        } elseif ($request->get('filter') === 'broken') {
            $query->where('http_status', '>=', 400);
        } elseif ($request->get('filter') === 'deep') {
            $query->where('depth_from_homepage', '>', 4);
        }

        // Search
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('url', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        // Sort
        $sort = $request->get('sort', 'inbound_links_count');
        $dir = $request->get('dir', 'desc');
        $allowedSorts = ['inbound_links_count', 'outbound_links_count', 'page_authority_score', 'depth_from_homepage', 'word_count'];
        if (in_array($sort, $allowedSorts)) {
            $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
        }

        $pages = $query->paginate(50);

        return view('internal-links.pages', [
            'project' => $internalLink,
            'pages' => $pages,
        ]);
    }

    /**
     * Full links table.
     */
    public function links(Request $request, InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $query = InternalLink::where('project_id', $internalLink->id);

        // Filters
        if ($request->get('filter') === 'broken') {
            $query->where('is_broken', true);
        } elseif ($request->get('filter') === 'nofollow') {
            $query->where('is_follow', false);
        } elseif ($request->get('filter') === 'content') {
            $query->where('link_position', 'content');
        }

        if ($position = $request->get('position')) {
            $query->where('link_position', $position);
        }

        if ($type = $request->get('type')) {
            $query->where('anchor_type', $type);
        }

        // Search
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('anchor_text', 'like', "%{$search}%")
                  ->orWhere('source_url', 'like', "%{$search}%")
                  ->orWhere('target_url', 'like', "%{$search}%");
            });
        }

        $links = $query->latest()->paginate(50);

        return view('internal-links.links', [
            'project' => $internalLink,
            'links' => $links,
        ]);
    }

    /**
     * Issues list with filters.
     */
    public function issues(Request $request, InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $query = InternalLinkIssue::where('project_id', $internalLink->id);

        if ($severity = $request->get('severity')) {
            $query->where('severity', $severity);
        }

        if ($type = $request->get('type')) {
            $query->where('issue_type', $type);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'open'); // Default to open
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('source_url', 'like', "%{$search}%")
                  ->orWhere('target_url', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')");

        $issues = $query->paginate(30);

        // Summary counts
        $counts = InternalLinkIssue::where('project_id', $internalLink->id)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN severity='critical' AND status='open' THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN severity='warning' AND status='open' THEN 1 ELSE 0 END) as warning_count,
                SUM(CASE WHEN severity='info' AND status='open' THEN 1 ELSE 0 END) as info_count,
                SUM(CASE WHEN status='fixed' THEN 1 ELSE 0 END) as fixed_count
            ")
            ->first();

        return view('internal-links.issues', [
            'project' => $internalLink,
            'issues' => $issues,
            'counts' => $counts,
        ]);
    }

    /**
     * Update issue status.
     */
    public function updateIssue(Request $request, InternalLinkProject $internalLink, InternalLinkIssue $issue)
    {
        $this->authorizeProject($internalLink);

        $validated = $request->validate([
            'status' => 'required|in:open,fixed,ignored',
        ]);

        $issue->update(['status' => $validated['status']]);

        return back()->with('success', 'Issue status updated.');
    }

    /**
     * AI opportunity list.
     */
    public function opportunities(Request $request, InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $query = InternalLinkOpportunity::where('project_id', $internalLink->id);

        if ($impact = $request->get('impact')) {
            $query->where('traffic_impact', $impact);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'pending');
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('source_url', 'like', "%{$search}%")
                  ->orWhere('target_url', 'like', "%{$search}%")
                  ->orWhere('suggested_anchor', 'like', "%{$search}%");
            });
        }

        $opportunities = $query->orderByDesc('relevance_score')->paginate(20);

        return view('internal-links.opportunities', [
            'project' => $internalLink,
            'opportunities' => $opportunities,
        ]);
    }

    /**
     * Update opportunity status.
     */
    public function updateOpportunity(Request $request, InternalLinkProject $internalLink, InternalLinkOpportunity $opportunity)
    {
        $this->authorizeProject($internalLink);

        $validated = $request->validate([
            'status' => 'required|in:pending,accepted,dismissed',
        ]);

        $opportunity->update(['status' => $validated['status']]);

        return back()->with('success', 'Opportunity updated.');
    }

    /**
     * Visual link graph page.
     */
    public function graph(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        return view('internal-links.graph', [
            'project' => $internalLink,
        ]);
    }

    /**
     * Graph data API endpoint (JSON).
     */
    public function graphData(InternalLinkProject $internalLink, LinkGraphService $graphService)
    {
        $this->authorizeProject($internalLink);

        return response()->json($graphService->getGraphData($internalLink));
    }

    /**
     * Orphan pages list.
     */
    public function orphans(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $orphans = InternalLinkPage::where('project_id', $internalLink->id)
            ->where('is_orphan', true)
            ->orderByDesc('word_count')
            ->paginate(30);

        // Get suggested fixes (opportunities that target orphan pages)
        $orphanUrls = $orphans->pluck('url')->toArray();
        $suggestions = InternalLinkOpportunity::where('project_id', $internalLink->id)
            ->whereIn('target_url', $orphanUrls)
            ->where('status', 'pending')
            ->get()
            ->groupBy('target_url');

        return view('internal-links.orphans', [
            'project' => $internalLink,
            'orphans' => $orphans,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Anchor text analysis.
     */
    public function anchors(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $links = InternalLink::where('project_id', $internalLink->id)
            ->whereNotNull('anchor_text')
            ->where('anchor_text', '!=', '')
            ->get();

        // Group by anchor text
        $anchorGroups = $links->groupBy(fn($l) => strtolower(trim($l->anchor_text)));

        $anchors = $anchorGroups->map(function ($group, $anchor) {
            $genericAnchors = ['click here', 'here', 'read more', 'more', 'link', 'this', 'page', 'article', 'learn more', 'find out more', 'see more', 'continue reading'];
            $wordCount = str_word_count($anchor);

            $assessment = 'good';
            if (in_array($anchor, $genericAnchors)) $assessment = 'generic';
            elseif ($wordCount > 8) $assessment = 'too_long';
            elseif ($group->count() > 5) $assessment = 'overused';

            return [
                'anchor_text' => $group->first()->anchor_text,
                'count' => $group->count(),
                'targets' => $group->pluck('target_url')->unique()->take(5)->values(),
                'type' => $group->first()->anchor_type,
                'assessment' => $assessment,
            ];
        })->sortByDesc('count')->values();

        $totalUnique = $anchors->count();
        $genericCount = $anchors->where('assessment', 'generic')->count();
        $avgLength = $links->avg(fn($l) => str_word_count($l->anchor_text));
        $mostUsed = $anchors->first();

        return view('internal-links.anchors', [
            'project' => $internalLink,
            'anchors' => $anchors->take(100),
            'totalUnique' => $totalUnique,
            'genericCount' => $genericCount,
            'avgLength' => round($avgLength, 1),
            'mostUsed' => $mostUsed,
        ]);
    }

    /**
     * Export issues as CSV.
     */
    public function exportIssues(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $issues = InternalLinkIssue::where('project_id', $internalLink->id)->get();

        $csv = "Issue Type,Severity,Status,Source URL,Target URL,Anchor Text,Description,Recommendation\n";
        foreach ($issues as $issue) {
            $csv .= sprintf(
                "\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\"\n",
                $issue->issue_type,
                $issue->severity,
                $issue->status,
                $issue->source_url ?? '',
                $issue->target_url ?? '',
                str_replace('"', '""', $issue->anchor_text ?? ''),
                str_replace('"', '""', $issue->description),
                str_replace('"', '""', $issue->recommendation)
            );
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"internal-link-issues-{$internalLink->id}.csv\"",
        ]);
    }

    /**
     * Export links as CSV.
     */
    public function exportLinks(InternalLinkProject $internalLink)
    {
        $this->authorizeProject($internalLink);

        $links = InternalLink::where('project_id', $internalLink->id)->get();

        $csv = "Source URL,Target URL,Anchor Text,Anchor Type,Position,Follow,Broken,HTTP Status\n";
        foreach ($links as $link) {
            $csv .= sprintf(
                "\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",%d\n",
                $link->source_url,
                $link->target_url,
                str_replace('"', '""', $link->anchor_text ?? ''),
                $link->anchor_type,
                $link->link_position,
                $link->is_follow ? 'Yes' : 'No',
                $link->is_broken ? 'Yes' : 'No',
                $link->http_status ?? 0
            );
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"internal-links-{$internalLink->id}.csv\"",
        ]);
    }

    private function authorizeProject(InternalLinkProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
