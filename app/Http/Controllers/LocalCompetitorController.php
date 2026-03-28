<?php

namespace App\Http\Controllers;

use App\Models\LocalCompetitor;
use App\Models\LocalSeoProject;
use App\Services\LocalSeo\LocalCompetitorService;
use Illuminate\Http\Request;

class LocalCompetitorController extends Controller
{
    public function index(LocalSeoProject $localSeo, LocalCompetitorService $competitorService)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $competitors = $project->competitors()->get();
        $gaps = $competitorService->getGapAnalysis($project);

        return view('local-seo.competitors.index', compact('project', 'competitors', 'gaps'));
    }

    public function store(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'website_url' => 'nullable|url|max:2048',
            'category' => 'nullable|string|max:255',
        ]);

        LocalCompetitor::create([
            'project_id' => $localSeo->id,
            ...$validated,
            'added_at' => now(),
        ]);

        return back()->with('success', 'Competitor added!');
    }

    public function destroy(LocalSeoProject $localSeo, LocalCompetitor $competitor)
    {
        $this->authorizeProject($localSeo);

        $competitor->delete();

        return back()->with('success', 'Competitor removed.');
    }

    public function rankings(LocalSeoProject $localSeo, LocalCompetitorService $competitorService)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $competitors = $project->competitors()->get();
        $keywords = $project->keywords()->get();

        return view('local-seo.competitors.rankings', compact('project', 'competitors', 'keywords'));
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
