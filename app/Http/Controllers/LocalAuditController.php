<?php

namespace App\Http\Controllers;

use App\Jobs\LocalSeo\RunLocalAuditJob;
use App\Models\LocalAuditIssue;
use App\Models\LocalSeoProject;
use App\Services\LocalSeo\LocalAuditService;
use Illuminate\Http\Request;

class LocalAuditController extends Controller
{
    public function index(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $issues = $project->auditIssues()->where('status', 'open')
            ->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')")
            ->get();

        // Group by category
        $categories = [
            'gbp' => ['label' => 'GBP Optimization', 'max' => 30, 'issues' => collect()],
            'reviews' => ['label' => 'Review Signals', 'max' => 25, 'issues' => collect()],
            'citations' => ['label' => 'Citation Consistency', 'max' => 20, 'issues' => collect()],
            'keywords' => ['label' => 'Local Keywords', 'max' => 15, 'issues' => collect()],
            'onpage' => ['label' => 'On-Page Signals', 'max' => 10, 'issues' => collect()],
        ];

        $categoryMap = [
            'gbp_incomplete' => 'gbp', 'unverified_listing' => 'gbp', 'suspended_listing' => 'gbp',
            'low_reviews' => 'reviews', 'no_reply' => 'reviews',
            'nap_inconsistent' => 'citations', 'missing_citation' => 'citations',
            'keyword_not_ranking' => 'keywords', 'competitor_outranking' => 'keywords',
            'missing_schema' => 'onpage', 'no_local_content' => 'onpage',
        ];

        foreach ($issues as $issue) {
            $cat = $categoryMap[$issue->issue_type] ?? 'gbp';
            if (isset($categories[$cat])) {
                $categories[$cat]['issues']->push($issue);
            }
        }

        return view('local-seo.audit.index', compact('project', 'categories'));
    }

    public function run(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        RunLocalAuditJob::dispatch($localSeo);

        return back()->with('success', 'Audit started!');
    }

    public function issues(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $query = $project->auditIssues();

        if ($severity = $request->get('severity')) {
            $query->where('severity', $severity);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'open');
        }

        $issues = $query->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')")->paginate(30);

        return view('local-seo.audit.issues', compact('project', 'issues'));
    }

    public function updateIssue(LocalSeoProject $localSeo, LocalAuditIssue $issue, Request $request)
    {
        $this->authorizeProject($localSeo);

        $issue->update(['status' => $request->validate(['status' => 'required|in:open,fixed,ignored'])['status']]);

        return back()->with('success', 'Issue updated.');
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
