<?php

namespace App\Jobs\Keywords;

use App\Models\Project;
use App\Models\SyncLog;
use App\Services\Keywords\GscKeywordService;
use App\Services\Keywords\OpportunityScoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PullGscKeywordsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 600;

    public function __construct(
        private Project $project,
    ) {}

    public function handle(
        GscKeywordService $gscService,
        OpportunityScoreService $opportunityService,
    ): void {
        $syncLog = SyncLog::create([
            'project_id' => $this->project->id,
            'type' => 'keyword_research_gsc',
            'status' => 'pending',
            'date_from' => now()->subMonths(3)->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
            'started_at' => now(),
        ]);

        $syncLog->markRunning();

        try {
            $user = $this->project->user;

            // 1. Pull all keywords from GSC
            $result = $gscService->pullAllKeywords($user, $this->project);

            // 2. Detect SERP feature opportunities
            $gscService->getSerpFeatureOpportunities($this->project);

            // 3. Score all keyword opportunities
            $opportunityService->scoreAll($this->project);

            $syncLog->markCompleted(
                $result['total_rows'],
                $result['keywords_updated']
            );

            Log::info('GSC keyword pull complete', [
                'project' => $this->project->id,
                'keywords' => $result['keywords_updated'],
            ]);

        } catch (\Throwable $e) {
            $syncLog->markFailed($e->getMessage());
            Log::error('GSC keyword pull failed', [
                'project' => $this->project->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return ['keyword-gsc-pull', 'project:' . $this->project->id];
    }
}
