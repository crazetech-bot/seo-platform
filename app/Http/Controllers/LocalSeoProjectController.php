<?php

namespace App\Http\Controllers;

use App\Jobs\LocalSeo\SyncGbpProfileJob;
use App\Models\LocalSeoProject;
use Illuminate\Http\Request;

class LocalSeoProjectController extends Controller
{
    public function index()
    {
        $projects = LocalSeoProject::where('user_id', auth()->id())
            ->withCount(['keywords', 'citations', 'auditIssues', 'competitors'])
            ->latest()
            ->get();

        return view('local-seo.index', compact('projects'));
    }

    public function create()
    {
        return view('local-seo.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'business_name' => 'required|string|max:255',
            'primary_category' => 'nullable|string|max:255',
            'website_url' => 'nullable|url|max:2048',
            'primary_phone' => 'nullable|string|max:50',
            'primary_address' => 'nullable|string|max:500',
            'primary_city' => 'nullable|string|max:100',
            'primary_state' => 'nullable|string|max:100',
            'primary_zip' => 'nullable|string|max:20',
            'primary_country' => 'nullable|string|max:5',
        ]);

        $project = LocalSeoProject::create([
            'user_id' => auth()->id(),
            ...$validated,
            'primary_country' => $validated['primary_country'] ?? 'US',
            'status' => 'pending',
        ]);

        SyncGbpProfileJob::dispatch($project);

        return redirect()->route('local-seo.show', $project)
            ->with('success', 'Local SEO project created! Initial scan started.');
    }

    public function show(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $project->load('gbpProfile');
        $project->loadCount(['keywords', 'citations', 'auditIssues', 'competitors']);

        $gbp = $project->gbpProfile;

        // Score categories
        $auditIssues = $project->auditIssues()->where('status', 'open')->get();
        $criticalCount = $auditIssues->where('severity', 'critical')->count();
        $warningCount = $auditIssues->where('severity', 'warning')->count();

        // Keyword stats
        $keywords = $project->keywords;
        $inPackCount = $keywords->where('local_pack_present', true)->count();
        $totalKeywords = $keywords->count();

        // NAP stats
        $totalCitations = $project->citations()->count();
        $consistentCitations = $project->citations()->where('nap_status', 'consistent')->count();
        $napScore = $totalCitations > 0 ? round(($consistentCitations / $totalCitations) * 100) : 0;

        // GBP insights (last 30 days)
        $insightsSummary = null;
        if ($gbp) {
            $insightsSummary = $gbp->insights()
                ->where('date', '>=', now()->subDays(30))
                ->selectRaw('
                    SUM(views_search) as total_views_search,
                    SUM(views_maps) as total_views_maps,
                    SUM(clicks_website) as total_clicks,
                    SUM(clicks_phone) as total_calls,
                    SUM(clicks_directions) as total_directions
                ')
                ->first();
        }

        return view('local-seo.show', compact(
            'project', 'gbp', 'auditIssues', 'criticalCount', 'warningCount',
            'inPackCount', 'totalKeywords', 'napScore', 'totalCitations',
            'consistentCitations', 'insightsSummary'
        ));
    }

    public function status(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        return response()->json([
            'status' => $localSeo->status,
            'local_seo_score' => $localSeo->local_seo_score,
            'error_message' => $localSeo->error_message,
        ]);
    }

    public function destroy(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);
        $name = $localSeo->name;
        $localSeo->delete();

        return redirect()->route('local-seo.index')
            ->with('success', "Project \"{$name}\" deleted.");
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
