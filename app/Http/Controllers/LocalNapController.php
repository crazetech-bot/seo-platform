<?php

namespace App\Http\Controllers;

use App\Jobs\LocalSeo\ScanNapConsistencyJob;
use App\Models\LocalNapIssue;
use App\Models\LocalSeoProject;
use App\Services\LocalSeo\NapConsistencyService;
use Illuminate\Http\Request;

class LocalNapController extends Controller
{
    public function index(LocalSeoProject $localSeo, NapConsistencyService $napService)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $napScore = $napService->calculateScore($project);

        $fieldScores = [];
        foreach (['name', 'address', 'phone', 'website'] as $field) {
            $total = $project->citations()->where('nap_status', '!=', 'missing')->count();
            $issues = $project->napIssues()->where('field_type', $field)->where('status', 'open')->count();
            $fieldScores[$field] = $total > 0 ? round((($total - $issues) / $total) * 100) : 100;
        }

        $criticalIssues = $project->napIssues()->where('severity', 'critical')->where('status', 'open')->count();
        $warningIssues = $project->napIssues()->where('severity', 'warning')->where('status', 'open')->count();

        return view('local-seo.nap.index', compact('project', 'napScore', 'fieldScores', 'criticalIssues', 'warningIssues'));
    }

    public function scan(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        ScanNapConsistencyJob::dispatch($localSeo);

        return back()->with('success', 'NAP consistency scan started!');
    }

    public function citations(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $query = $project->citations();

        if ($status = $request->get('status')) {
            $query->where('nap_status', $status);
        }

        $citations = $query->orderByRaw("FIELD(nap_status, 'inconsistent', 'missing', 'unclaimed', 'consistent')")->get();

        return view('local-seo.nap.citations', compact('project', 'citations'));
    }

    public function issues(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $query = $project->napIssues();

        if ($severity = $request->get('severity')) {
            $query->where('severity', $severity);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        } else {
            $query->where('status', 'open');
        }

        $issues = $query->orderByRaw("FIELD(severity, 'critical', 'warning', 'info')")->get();

        return view('local-seo.nap.issues', compact('project', 'issues'));
    }

    public function fix(LocalSeoProject $localSeo, LocalNapIssue $issue)
    {
        $this->authorizeProject($localSeo);

        $issue->update(['status' => 'fixed']);

        return back()->with('success', 'Issue marked as fixed.');
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
