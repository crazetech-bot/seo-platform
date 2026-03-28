<?php

namespace App\Jobs\Keywords;

use App\Models\Keyword;
use App\Models\Project;
use App\Services\Keywords\AiKeywordService;
use App\Services\Keywords\OpportunityScoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunAiKeywordAnalysisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;
    public int $timeout = 300;

    public function __construct(
        private Project $project,
    ) {}

    public function handle(
        AiKeywordService $aiService,
        OpportunityScoreService $opportunityService,
    ): void {
        try {
            // 1. Classify intent for all unclassified keywords
            $unclassified = Keyword::where('project_id', $this->project->id)
                ->whereNull('intent_type')
                ->pluck('keyword', 'id');

            if ($unclassified->isNotEmpty()) {
                $intents = $aiService->classifyIntent($unclassified->values()->toArray());

                foreach ($unclassified as $id => $keywordText) {
                    if (isset($intents[$keywordText])) {
                        Keyword::where('id', $id)->update([
                            'intent_type' => $intents[$keywordText],
                        ]);
                    }
                }

                Log::info("Classified intent for {$unclassified->count()} keywords", [
                    'project' => $this->project->id,
                ]);
            }

            // 2. Estimate difficulty for keywords without difficulty scores
            $noDifficulty = Keyword::where('project_id', $this->project->id)
                ->whereNull('difficulty_score')
                ->limit(50)
                ->get();

            foreach ($noDifficulty as $keyword) {
                $estimate = $aiService->estimateDifficulty(
                    $keyword->keyword,
                    $keyword->avg_position > 0 ? $keyword->avg_position : null,
                    $keyword->avg_ctr > 0 ? $keyword->avg_ctr : null
                );

                $keyword->update([
                    'difficulty_score' => $estimate['difficulty'],
                    'confidence_level' => $estimate['confidence'],
                ]);

                // Polite delay between API calls
                usleep(500000);
            }

            // 3. Re-score all opportunities with updated data
            $opportunityService->scoreAll($this->project);

            Log::info('AI keyword analysis complete', [
                'project' => $this->project->id,
                'classified' => $unclassified->count(),
                'difficulty_estimated' => $noDifficulty->count(),
            ]);

        } catch (\Throwable $e) {
            Log::error('AI keyword analysis failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return ['keyword-ai-analysis', 'project:' . $this->project->id];
    }
}
