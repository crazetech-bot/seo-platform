<?php

namespace App\Http\Controllers;

use App\Jobs\Competitive\RunCompetitorAnalysisJob;
use App\Models\Competitor;
use App\Models\CompetitorProject;
use App\Models\CompetitorSnapshot;
use App\Services\Competitive\AiCompetitorService;
use App\Services\Competitive\OwnDomainBaselineService;
use App\Services\Competitive\SerpAnalysisService;
use App\Services\Competitive\TrafficEstimationService;
use Illuminate\Http\Request;

class CompetitorAnalysisController extends Controller
{
    public function __construct(
        private AiCompetitorService $aiService,
        private OwnDomainBaselineService $baselineService,
        private SerpAnalysisService $serpService,
        private TrafficEstimationService $trafficService,
    ) {}

    /**
     * Traffic distribution by country/continent.
     */
    public function traffic(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        $competitors = $competitor->competitors()->with('traffic')->get();

        $trafficData = [];
        foreach ($competitors as $comp) {
            $trafficData[$comp->id] = [
                'domain' => $comp->domain,
                'label' => $comp->getDisplayName(),
                'countries' => $this->trafficService->getTopCountries($comp, 10),
                'continents' => $this->trafficService->getContinentBreakdown($comp),
            ];
        }

        return view('competitors.traffic', [
            'project' => $competitor,
            'competitors' => $competitors,
            'trafficData' => $trafficData,
        ]);
    }

    /**
     * Full keyword comparison table.
     */
    public function keywords(CompetitorProject $competitor, Request $request)
    {
        $this->authorizeProject($competitor);

        $competitors = $competitor->competitors;
        $selectedId = $request->get('competitor_id', $competitors->first()?->id);
        $selected = $competitors->firstWhere('id', $selectedId);

        $keywords = collect();
        $filters = $request->only(['intent', 'min_volume', 'max_difficulty', 'gap_type']);

        if ($selected) {
            $query = $selected->keywords()->orderBy('position');

            if (!empty($filters['intent'])) {
                $query->where('intent_type', $filters['intent']);
            }
            if (!empty($filters['min_volume'])) {
                $query->where('search_volume', '>=', (int) $filters['min_volume']);
            }
            if (!empty($filters['max_difficulty'])) {
                $query->where('keyword_difficulty', '<=', (float) $filters['max_difficulty']);
            }

            $keywords = $query->paginate(50);
        }

        $ourPositions = $this->baselineService->getPositionMap($competitor);

        return view('competitors.keywords', [
            'project' => $competitor,
            'competitors' => $competitors,
            'selected' => $selected,
            'keywords' => $keywords,
            'ourPositions' => $ourPositions,
            'filters' => $filters,
        ]);
    }

    /**
     * Keyword gap analysis view.
     */
    public function gaps(CompetitorProject $competitor, Request $request)
    {
        $this->authorizeProject($competitor);

        $query = $competitor->keywordGaps()->orderByDesc('opportunity_score');

        $tier = $request->get('tier');
        if ($tier === 'quick_win') {
            $query->where('opportunity_score', '>=', 70);
        } elseif ($tier === 'strategic') {
            $query->whereBetween('opportunity_score', [40, 69.99]);
        } elseif ($tier === 'long_term') {
            $query->where('opportunity_score', '<', 40);
        }

        $gaps = $query->paginate(50);

        $summary = [
            'total' => $competitor->keywordGaps()->count(),
            'quick_wins' => $competitor->keywordGaps()->where('opportunity_score', '>=', 70)->count(),
            'strategic' => $competitor->keywordGaps()->whereBetween('opportunity_score', [40, 69.99])->count(),
            'long_term' => $competitor->keywordGaps()->where('opportunity_score', '<', 40)->count(),
            'missing' => $competitor->keywordGaps()->whereNull('we_rank')->count(),
        ];

        // AI gap analysis
        $aiAnalysis = null;
        if ($this->aiService->isConfigured()) {
            $ourKeywords = $this->baselineService->getBaseline($competitor)['keywords'];
            $theirKeywords = [];
            foreach ($competitor->competitors as $comp) {
                $theirKeywords = array_merge($theirKeywords, $comp->keywords()->limit(50)->get()->toArray());
            }
            if (!empty($ourKeywords) && !empty($theirKeywords)) {
                $aiAnalysis = $this->aiService->analyzeKeywordGaps($competitor, $ourKeywords, $theirKeywords);
            }
        }

        return view('competitors.gaps', [
            'project' => $competitor,
            'gaps' => $gaps,
            'summary' => $summary,
            'aiAnalysis' => $aiAnalysis,
            'currentTier' => $tier,
        ]);
    }

    /**
     * SERP features breakdown.
     */
    public function serp(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        $competitors = $competitor->competitors()->with('serpFeatures')->get();

        $featureData = [];
        foreach ($competitors as $comp) {
            $featureData[$comp->id] = [
                'domain' => $comp->domain,
                'label' => $comp->getDisplayName(),
                'features' => $this->serpService->getFeatureSummary($comp),
            ];
        }

        // AI SERP opportunity recommendations
        $serpOpportunities = [];
        if ($this->aiService->isConfigured()) {
            $allFeatures = [];
            foreach ($featureData as $data) {
                foreach ($data['features'] as $type => $count) {
                    $allFeatures[$type] = ($allFeatures[$type] ?? 0) + $count;
                }
            }
            if (!empty($allFeatures)) {
                $serpOpportunities = $this->aiService->getSerpOpportunityMap($allFeatures, $competitor->my_domain);
            }
        }

        return view('competitors.serp', [
            'project' => $competitor,
            'competitors' => $competitors,
            'featureData' => $featureData,
            'serpOpportunities' => $serpOpportunities,
        ]);
    }

    /**
     * Paid campaign intelligence view.
     */
    public function ads(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        $competitors = $competitor->competitors()->with('ads')->get();

        $adData = [];
        $adAnalysis = [];

        foreach ($competitors as $comp) {
            $adData[$comp->id] = [
                'domain' => $comp->domain,
                'label' => $comp->getDisplayName(),
                'ads' => $comp->ads,
                'total' => $comp->ads->count(),
            ];

            if ($this->aiService->isConfigured()) {
                $adAnalysis[$comp->id] = $this->aiService->analyzeAdCampaigns(
                    $comp,
                    $comp->ads->toArray()
                );
            }
        }

        return view('competitors.ads', [
            'project' => $competitor,
            'competitors' => $competitors,
            'adData' => $adData,
            'adAnalysis' => $adAnalysis,
            'aiConfigured' => $this->aiService->isConfigured(),
        ]);
    }

    /**
     * Trend tracking / dynamics view.
     */
    public function dynamics(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        $competitors = $competitor->competitors;

        $trends = [];
        $dynamicsAnalysis = [];

        foreach ($competitors as $comp) {
            $snapshots = CompetitorSnapshot::where('competitor_id', $comp->id)
                ->orderBy('recorded_at')
                ->get()
                ->groupBy('metric');

            $trends[$comp->id] = [
                'domain' => $comp->domain,
                'label' => $comp->getDisplayName(),
                'total_keywords' => $snapshots->get('total_keywords', collect())->map(fn($s) => ['date' => $s->recorded_at->format('M d'), 'value' => $s->value]),
                'avg_position' => $snapshots->get('avg_position', collect())->map(fn($s) => ['date' => $s->recorded_at->format('M d'), 'value' => $s->value]),
                'estimated_traffic' => $snapshots->get('estimated_traffic', collect())->map(fn($s) => ['date' => $s->recorded_at->format('M d'), 'value' => $s->value]),
            ];

            if ($this->aiService->isConfigured() && $snapshots->isNotEmpty()) {
                $dynamicsAnalysis[$comp->id] = $this->aiService->analyzeDynamics(
                    $comp,
                    $snapshots->flatten()->toArray()
                );
            }
        }

        return view('competitors.dynamics', [
            'project' => $competitor,
            'competitors' => $competitors,
            'trends' => $trends,
            'dynamicsAnalysis' => $dynamicsAnalysis,
        ]);
    }

    /**
     * Trigger a re-analysis of the project.
     */
    public function refresh(CompetitorProject $competitor)
    {
        $this->authorizeProject($competitor);

        RunCompetitorAnalysisJob::dispatch($competitor->id);

        return back()->with('success', 'Analysis refresh started. Results will update in a few minutes.');
    }

    private function authorizeProject(CompetitorProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
