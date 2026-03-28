<?php

namespace App\Http\Controllers;

use App\Jobs\Keywords\BuildTopicClustersJob;
use App\Jobs\Keywords\PullGscKeywordsJob;
use App\Jobs\Keywords\RunAiKeywordAnalysisJob;
use App\Models\Keyword;
use App\Models\KeywordOpportunity;
use App\Models\KeywordTopicCluster;
use App\Models\Project;
use App\Services\Keywords\AiKeywordService;
use App\Services\Keywords\OpportunityScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KeywordResearchController extends Controller
{
    public function __construct(
        private AiKeywordService $aiService,
        private OpportunityScoreService $opportunityService,
    ) {}

    // ── Project Dashboard ──

    /**
     * Keyword research dashboard for a project.
     */
    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $totalKeywords = $project->keywords()->count();
        $avgPosition = round($project->keywords()->avg('avg_position') ?? 0, 1);

        $opportunitySummary = $this->opportunityService->getSummary($project);

        // Intent distribution for chart
        $intentDistribution = $project->keywords()
            ->select('intent_type', DB::raw('COUNT(*) as count'))
            ->whereNotNull('intent_type')
            ->groupBy('intent_type')
            ->pluck('count', 'intent_type')
            ->toArray();

        // Top 5 quick wins
        $quickWins = KeywordOpportunity::where('project_id', $project->id)
            ->where('tier', 'quick_win')
            ->with('keyword')
            ->orderByDesc('opportunity_score')
            ->limit(5)
            ->get();

        // Volume vs Difficulty scatter data
        $scatterData = $project->keywords()
            ->whereNotNull('difficulty_score')
            ->select('keyword', 'search_volume', 'difficulty_score', 'priority_score')
            ->limit(100)
            ->get();

        // Topic clusters count
        $clusterCount = $project->topicClusters()->count();

        $lastSync = $project->latestSync('keyword_research_gsc');
        $aiConfigured = $this->aiService->isConfigured();

        return view('keywords.research.show', compact(
            'project', 'totalKeywords', 'avgPosition',
            'opportunitySummary', 'intentDistribution', 'quickWins',
            'scatterData', 'clusterCount', 'lastSync', 'aiConfigured'
        ));
    }

    // ── AI Discovery ──

    /**
     * Show the AI keyword discovery page.
     */
    public function discover(Project $project)
    {
        $this->authorize('view', $project);

        $aiConfigured = $this->aiService->isConfigured();

        return view('keywords.research.discover', compact('project', 'aiConfigured'));
    }

    /**
     * Run AI keyword idea generation (AJAX endpoint).
     */
    public function runDiscover(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'seed_keyword' => 'required|string|max:200',
            'count' => 'integer|min:5|max:30',
        ]);

        if (!$this->aiService->isConfigured()) {
            return response()->json(['error' => 'AI service not configured. Add ANTHROPIC_API_KEY to .env'], 422);
        }

        $ideas = $this->aiService->generateKeywordIdeas(
            $validated['seed_keyword'],
            $project,
            $validated['count'] ?? 20
        );

        return response()->json(['ideas' => $ideas]);
    }

    /**
     * Add AI-discovered keywords to the project.
     */
    public function addKeywords(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'keywords' => 'required|array|min:1',
            'keywords.*.keyword' => 'required|string|max:500',
            'keywords.*.intent_type' => 'nullable|string|in:informational,navigational,commercial,transactional',
            'keywords.*.suggested_content_type' => 'nullable|string',
        ]);

        $added = 0;
        DB::transaction(function () use ($project, $validated, &$added) {
            foreach ($validated['keywords'] as $kw) {
                Keyword::firstOrCreate(
                    [
                        'project_id' => $project->id,
                        'keyword' => $kw['keyword'],
                    ],
                    [
                        'intent_type' => $kw['intent_type'] ?? null,
                        'status' => 'discovered',
                        'confidence_level' => 'medium',
                    ]
                );
                $added++;
            }
        });

        return back()->with('success', "{$added} keywords added to project.");
    }

    // ── Opportunities ──

    /**
     * Show the opportunity board.
     */
    public function opportunities(Project $project, Request $request)
    {
        $this->authorize('view', $project);

        $tiered = $this->opportunityService->getTieredOpportunities($project);
        $summary = $this->opportunityService->getSummary($project);

        return view('keywords.research.opportunities', compact('project', 'tiered', 'summary'));
    }

    /**
     * Get AI recommendation for a keyword (AJAX).
     */
    public function recommendation(Request $request, Project $project, Keyword $keyword)
    {
        $this->authorize('view', $project);

        $rec = $this->aiService->getKeywordRecommendation($keyword);

        return response()->json($rec);
    }

    // ── Topic Clusters ──

    /**
     * Show topic clusters page.
     */
    public function clusters(Project $project)
    {
        $this->authorize('view', $project);

        $clusters = KeywordTopicCluster::where('project_id', $project->id)
            ->orderByDesc('total_volume')
            ->get();

        $aiConfigured = $this->aiService->isConfigured();

        return view('keywords.research.clusters', compact('project', 'clusters', 'aiConfigured'));
    }

    /**
     * Build a topic cluster (dispatches job).
     */
    public function buildCluster(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'pillar_topic' => 'required|string|max:200',
        ]);

        BuildTopicClustersJob::dispatch($project, $validated['pillar_topic']);

        return back()->with('success', "Building topic cluster for \"{$validated['pillar_topic']}\". This may take a minute.");
    }

    // ── Traffic Forecast ──

    /**
     * Show the traffic forecast page.
     */
    public function forecast(Project $project)
    {
        $this->authorize('view', $project);

        $keywords = Keyword::where('project_id', $project->id)
            ->where('total_impressions', '>', 0)
            ->orderByDesc('total_impressions')
            ->limit(100)
            ->get();

        // Generate forecasts for top keywords
        $forecasts = $keywords->map(function ($kw) {
            $volume = $kw->search_volume ?? $kw->total_impressions ?? 0;
            return $this->aiService->forecastTraffic(
                $kw->keyword,
                $volume,
                $kw->avg_position > 0 ? (int)$kw->avg_position : null,
                3
            );
        })->filter(fn($f) => $f['traffic_gain'] > 0)
          ->sortByDesc('traffic_gain')
          ->values();

        $totalCurrentTraffic = $forecasts->sum('current_traffic');
        $totalForecastedTraffic = $forecasts->sum('forecasted_traffic');

        return view('keywords.research.forecast', compact(
            'project', 'forecasts', 'totalCurrentTraffic', 'totalForecastedTraffic'
        ));
    }

    // ── Sync & Analysis ──

    /**
     * Trigger GSC keyword pull + opportunity scoring.
     */
    public function syncGsc(Project $project)
    {
        $this->authorize('update', $project);

        PullGscKeywordsJob::dispatch($project);

        return back()->with('success', 'GSC keyword sync started. This may take a few minutes.');
    }

    /**
     * Trigger AI analysis (intent classification + difficulty estimation).
     */
    public function runAnalysis(Project $project)
    {
        $this->authorize('update', $project);

        RunAiKeywordAnalysisJob::dispatch($project);

        return back()->with('success', 'AI keyword analysis started. Keywords will be classified and scored.');
    }

    // ── Export ──

    /**
     * Export keyword data as CSV.
     */
    public function exportCsv(Project $project): StreamedResponse
    {
        $this->authorize('view', $project);

        $filename = "keywords-{$project->domain}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($project) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Keyword', 'Search Volume', 'Avg Position', 'Clicks', 'Impressions',
                'CTR', 'Difficulty', 'Intent', 'Priority Score', 'Opportunity Score',
                'Tier', 'Traffic Potential', 'SERP Features', 'Page URL',
            ]);

            Keyword::where('project_id', $project->id)
                ->with('opportunity')
                ->orderByDesc('priority_score')
                ->chunk(200, function ($keywords) use ($handle) {
                    foreach ($keywords as $kw) {
                        fputcsv($handle, [
                            $kw->keyword,
                            $kw->search_volume ?? '',
                            $kw->avg_position,
                            $kw->total_clicks,
                            $kw->total_impressions,
                            round(($kw->avg_ctr ?? 0) * 100, 2) . '%',
                            $kw->difficulty_score ?? '',
                            $kw->intent_type ?? '',
                            $kw->priority_score,
                            $kw->opportunity?->opportunity_score ?? '',
                            $kw->opportunity?->tier ?? '',
                            $kw->opportunity?->traffic_potential ?? '',
                            implode(', ', $kw->serp_features ?? []),
                            $kw->page_url ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
