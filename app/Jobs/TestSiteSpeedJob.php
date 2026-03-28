<?php

namespace App\Jobs;

use App\Models\Project;
use App\Models\SyncLog;
use App\Services\SiteSpeedService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TestSiteSpeedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 600;

    public function __construct(
        private Project $project
    ) {}

    public function handle(SiteSpeedService $service): void
    {
        $pageCount = $this->project->siteSpeedPages()->active()->count();

        if ($pageCount === 0) {
            Log::info("Site speed test skipped — no monitored pages for project {$this->project->id}");
            return;
        }

        $syncLog = SyncLog::create([
            'project_id' => $this->project->id,
            'type' => 'site_speed',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]);

        $syncLog->markRunning();

        try {
            Log::info("Starting site speed tests for project {$this->project->id}", [
                'pages' => $pageCount,
            ]);

            $tested = $service->testAllPages($this->project);

            $syncLog->markCompleted(fetched: $tested, stored: $tested);

            Log::info("Site speed tests completed for project {$this->project->id}", [
                'tests_completed' => $tested,
            ]);

        } catch (\Throwable $e) {
            $syncLog->markFailed($e->getMessage());
            Log::error("Site speed tests failed for project {$this->project->id}", [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function tags(): array
    {
        return [
            'site-speed',
            'project:' . $this->project->id,
        ];
    }
}
