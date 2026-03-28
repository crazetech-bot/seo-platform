<?php

namespace App\Jobs\Content;

use App\Models\ContentPage;
use App\Services\Content\AiVisibilityService;
use App\Services\Content\ContentGapService;
use App\Services\Content\OnPageScorerService;
use App\Services\Content\ReadabilityService;
use App\Services\Content\SuggestionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeContentPageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 300;

    public function __construct(
        private int $pageId
    ) {}

    public function handle(
        OnPageScorerService $scorer,
        ReadabilityService $readability,
        AiVisibilityService $aiVisibility,
        ContentGapService $gapService,
        SuggestionService $suggestionService,
    ): void {
        $page = ContentPage::find($this->pageId);
        if (!$page) return;

        Log::info("Analyzing content page: {$page->url}");

        // 1. On-Page SEO Score
        $seoScore = $scorer->scorePage($page);

        // 2. Readability Analysis
        $readabilityResult = $readability->analyze($page);

        // 3. AI Visibility Score
        $aiScore = $aiVisibility->scoreAiVisibility($page);

        // 4. Content Gap Analysis
        $gapService->analyzeGaps($page);

        // 5. Generate Suggestions
        $suggestionService->generateSuggestions($page);

        // 6. Update overall score
        $scores = [
            $seoScore?->score ?? 0,
            $readabilityResult?->flesch_score ?? 0,
            $aiScore?->score ?? 0,
        ];
        $overall = count(array_filter($scores)) > 0
            ? array_sum($scores) / count(array_filter($scores, fn($s) => $s > 0))
            : 0;

        $page->update([
            'seo_score' => $seoScore?->score,
            'readability_score' => $readabilityResult?->flesch_score,
            'ai_score' => $aiScore?->score,
            'overall_score' => round($overall, 2),
            'last_analyzed_at' => now(),
        ]);

        Log::info("Content analysis complete for: {$page->url}", ['overall' => $overall]);
    }
}
