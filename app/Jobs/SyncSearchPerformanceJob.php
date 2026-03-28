<?php

namespace App\Jobs;

use App\Models\Project;
use App\Models\SyncLog;
use App\Services\KeywordAnalysisService;
use App\Services\SearchConsoleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncSearchPerformanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 600; // 10 minutes

    public function __construct(
        private Project $project,
        private string $startDate,
        private string $endDate
    ) {}

    public function handle(
        SearchConsoleService $gscService,
        KeywordAnalysisService $analysisService
    ): void {
        $user = $this->project->user;

        // Create sync log
        $syncLog = SyncLog::create([
            'project_id' => $this->project->id,
            'type' => 'gsc_performance',
            'date_from' => $this->startDate,
            'date_to' => $this->endDate,
        ]);

        $syncLog->markRunning();

        try {
            // Fetch all data from GSC (handles pagination)
            Log::info("Syncing GSC data for project {$this->project->id}", [
                'start_date' => $this->startDate,
                'end_date' => $this->endDate,
            ]);

            $rawRows = $gscService->fetchAllSearchPerformance(
                $user,
                $this->project,
                $this->startDate,
                $this->endDate
            );

            // Process and store the data
            $result = $analysisService->processSearchData($this->project, $rawRows);

            $syncLog->markCompleted(
                fetched: count($rawRows),
                stored: $result['rows_stored']
            );

            Log::info("GSC sync completed for project {$this->project->id}", $result);

        } catch (\Throwable $e) {
            $syncLog->markFailed($e->getMessage());
            Log::error("GSC sync failed for project {$this->project->id}", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return [
            'gsc-sync',
            'project:' . $this->project->id,
        ];
    }
}
