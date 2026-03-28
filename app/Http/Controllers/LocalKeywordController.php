<?php

namespace App\Http\Controllers;

use App\Jobs\LocalSeo\CheckLocalKeywordsJob;
use App\Models\LocalKeyword;
use App\Models\LocalSeoProject;
use App\Services\LocalSeo\LocalKeywordService;
use Illuminate\Http\Request;

class LocalKeywordController extends Controller
{
    public function index(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $query = $project->keywords();

        if ($filter = $request->get('filter')) {
            if ($filter === 'in_pack') $query->where('local_pack_present', true);
            elseif ($filter === 'not_in_pack') $query->where('local_pack_present', false);
            elseif ($filter === 'page1') $query->where('organic_position', '<=', 10)->whereNotNull('organic_position');
        }

        if ($search = $request->get('search')) {
            $query->where('keyword', 'like', "%{$search}%");
        }

        $sort = $request->get('sort', 'local_pack_position');
        $keywords = $query->orderByRaw("CASE WHEN {$sort} IS NULL THEN 1 ELSE 0 END, {$sort} ASC")->paginate(30);

        $stats = [
            'total' => $project->keywords()->count(),
            'in_pack' => $project->keywords()->where('local_pack_present', true)->count(),
            'page1' => $project->keywords()->where('organic_position', '<=', 10)->whereNotNull('organic_position')->count(),
            'avg_pack' => round($project->keywords()->whereNotNull('local_pack_position')->avg('local_pack_position'), 1),
        ];

        return view('local-seo.keywords.index', compact('project', 'keywords', 'stats'));
    }

    public function create(LocalSeoProject $localSeo, LocalKeywordService $keywordService)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $suggestions = $keywordService->generateSuggestions($project);

        return view('local-seo.keywords.create', compact('project', 'suggestions'));
    }

    public function store(Request $request, LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $validated = $request->validate([
            'keywords' => 'required|string',
            'location_modifier' => 'nullable|string|max:100',
        ]);

        $lines = array_filter(array_map('trim', explode("\n", $validated['keywords'])));
        $count = 0;

        foreach ($lines as $line) {
            if (empty($line)) continue;

            LocalKeyword::firstOrCreate(
                ['project_id' => $localSeo->id, 'keyword' => $line],
                [
                    'location_modifier' => $validated['location_modifier'] ?? null,
                    'intent_type' => 'local',
                ]
            );
            $count++;
        }

        // Trigger ranking check
        CheckLocalKeywordsJob::dispatch($localSeo);

        return redirect()->route('local-seo.keywords', $localSeo)
            ->with('success', "{$count} keywords added! Ranking check started.");
    }

    public function refresh(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        CheckLocalKeywordsJob::dispatch($localSeo);

        return back()->with('success', 'Keyword ranking check started!');
    }

    public function suggestions(LocalSeoProject $localSeo, LocalKeywordService $keywordService)
    {
        $this->authorizeProject($localSeo);

        $suggestions = $keywordService->generateSuggestions($localSeo);

        return response()->json(['suggestions' => $suggestions]);
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
