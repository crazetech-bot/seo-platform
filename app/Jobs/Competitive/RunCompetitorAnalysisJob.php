<?php

namespace App\Jobs\Competitive;

use App\Models\Competitor;
use App\Models\CompetitorProject;
use App\Models\CompetitorSnapshot;
use App\Services\Competitive\AiCompetitorService;
use App\Services\Competitive\OwnDomainBaselineService;
use App\Services\Competitive\SerpAnalysisService;
use App\Services\Competitive\TrafficEstimationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunCompetitorAnalysisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 600;

    public function __construct(
        private int $projectId,
    ) {}

    public function handle(
        AiCompetitorService $aiService,
        OwnDomainBaselineService $baselineService,
        SerpAnalysisService $serpService,
        TrafficEstimationService $trafficService,
    ): void {
        $project = CompetitorProject::with('competitors')->findOrFail($this->projectId);

        Log::info("Starting competitor analysis for project: {$project->name}");

        // Step 1: Pull our own domain baseline
        $baseline = $baselineService->getBaseline($project);
        Log::info("Baseline: {$baseline['total']} keywords for {$project->my_domain}");

        // Step 2: Analyze each competitor
        foreach ($project->competitors as $competitor) {
            try {
                $this->analyzeCompetitor($competitor, $aiService, $serpService, $trafficService, $baseline);
            } catch (\Throwable $e) {
                Log::error("Failed to analyze competitor {$competitor->domain}", ['error' => $e->getMessage()]);
            }
        }

        // Step 3: Update keyword gaps
        $gapsUpdated = $baselineService->updateGaps($project);
        Log::info("Updated {$gapsUpdated} keyword gaps");

        Log::info("Competitor analysis complete for project: {$project->name}");
    }

    private function analyzeCompetitor(
        Competitor $competitor,
        AiCompetitorService $aiService,
        SerpAnalysisService $serpService,
        TrafficEstimationService $trafficService,
        array $baseline,
    ): void {
        Log::info("Analyzing competitor: {$competitor->domain}");

        // AI profiling
        if ($aiService->isConfigured()) {
            // Discover competitor keywords first
            $discovered = $aiService->discoverCompetitorKeywords($competitor, $baseline['keywords'] ?? []);
            Log::info("Discovered {$discovered} keywords for {$competitor->domain}");

            $keywordSample = $competitor->keywords()
                ->orderBy('position')
                ->limit(30)
                ->get()
                ->toArray();

            $aiService->profileCompetitor($competitor, $keywordSample);

            // SERP feature detection
            $serpService->analyzeSerpFeatures($competitor, $aiService);

            // Traffic estimation
            $trafficService->estimateTraffic($competitor, $aiService);

            // Ad campaign analysis
            $adSamples = $competitor->ads()->limit(10)->get()->toArray();
            $aiService->analyzeAdCampaigns($competitor, $adSamples);
        }

        // Snapshot metrics
        $this->snapshotMetrics($competitor);

        $competitor->update(['added_at' => now()]);
    }

    private function snapshotMetrics(Competitor $competitor): void
    {
        $totalKeywords = $competitor->keywords()->count();
        $avgPosition = $competitor->keywords()->avg('position') ?? 0;
        $estimatedTraffic = $competitor->traffic()->sum('estimated_visits');
        $overlapCount = $competitor->keywords()
            ->whereNotNull('position')
            ->count();

        CompetitorSnapshot::record($competitor->id, 'total_keywords', $totalKeywords);
        CompetitorSnapshot::record($competitor->id, 'avg_position', round($avgPosition, 2));
        CompetitorSnapshot::record($competitor->id, 'estimated_traffic', $estimatedTraffic);
        CompetitorSnapshot::record($competitor->id, 'keyword_overlap', $overlapCount);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Competitor analysis job failed for project {$this->projectId}", [
            'error' => $exception->getMessage(),
        ]);
    }
}
