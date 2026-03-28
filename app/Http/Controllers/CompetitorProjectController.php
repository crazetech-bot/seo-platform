<?php

namespace App\Http\Controllers;

use App\Jobs\Competitive\RunCompetitorAnalysisJob;
use App\Models\CompetitorProject;
use Illuminate\Http\Request;

class CompetitorProjectController extends Controller
{
    /**
     * List all competitor projects for the authenticated user.
     */
    public function index()
    {
        $projects = CompetitorProject::where('user_id', auth()->id())
            ->withCount('competitors')
            ->latest()
            ->get();

        return view('competitors.index', compact('projects'));
    }

    /**
     * Show the create competitor project form.
     */
    public function create()
    {
        return view('competitors.create');
    }

    /**
     * Store a new competitor project.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'my_domain' => 'required|string|max:255',
            'competitors' => 'required|array|min:1|max:10',
            'competitors.*.domain' => 'required|string|max:255',
            'competitors.*.label' => 'nullable|string|max:255',
        ]);

        $project = CompetitorProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'my_domain' => $this->normalizeDomain($validated['my_domain']),
        ]);

        foreach ($validated['competitors'] as $comp) {
            $project->competitors()->create([
                'domain' => $this->normalizeDomain($comp['domain']),
                'label' => $comp['label'] ?? null,
                'added_at' => now(),
            ]);
        }

        RunCompetitorAnalysisJob::dispatch($project->id);

        return redirect()->route('competitors.show', $project)
            ->with('success', "Project \"{$project->name}\" created. Analysis is running in background.");
    }

    /**
     * Show the competitor project overview dashboard.
     */
    public function show(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        $competitor->load(['competitors.keywords', 'competitors.traffic', 'competitors.serpFeatures']);

        $competitors = $competitor->competitors;
        $totalKeywords = 0;
        $totalGaps = $competitor->keywordGaps()->count();
        $competitorStats = [];

        foreach ($competitors as $comp) {
            $kwCount = $comp->keywords->count();
            $totalKeywords += $kwCount;
            $avgPos = $comp->keywords->avg('position');
            $trafficSum = $comp->traffic->sum('estimated_visits');
            $serpCount = $comp->serpFeatures->count();

            $competitorStats[] = [
                'id' => $comp->id,
                'domain' => $comp->domain,
                'label' => $comp->getDisplayName(),
                'keywords' => $kwCount,
                'avg_position' => $avgPos ? round($avgPos, 1) : null,
                'traffic' => $trafficSum,
                'serp_features' => $serpCount,
            ];
        }

        $quickWins = $competitor->keywordGaps()
            ->orderByDesc('opportunity_score')
            ->limit(5)
            ->get();

        return view('competitors.show', [
            'project' => $competitor,
            'competitors' => $competitors,
            'competitorStats' => $competitorStats,
            'totalKeywords' => $totalKeywords,
            'totalGaps' => $totalGaps,
            'quickWins' => $quickWins,
        ]);
    }

    /**
     * Normalize a domain string.
     */
    private function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');
        return $domain;
    }

    /**
     * Ensure the authenticated user owns this project.
     */
    private function authorizeProject(CompetitorProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
