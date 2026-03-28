<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\BacklinkService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckBacklinkHealthJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600; // 10 minutes

    public function __construct(
        protected int $projectId,
    ) {}

    public function handle(BacklinkService $backlinkService): void
    {
        $project = Project::findOrFail($this->projectId);

        Log::info("Starting backlink health check for project: {$project->name}");

        $backlinks = $project->backlinks()
            ->where('is_active', true)
            ->orderBy('last_seen_at', 'asc')
            ->limit(50) // Check 50 at a time to respect timeouts
            ->get();

        $checked = 0;
        $lost = 0;
        $broken = 0;

        foreach ($backlinks as $backlink) {
            $result = $backlinkService->checkBacklinkHealth($backlink);

            $checked++;

            if (isset($result['status'])) {
                if ($result['status'] === 'lost') $lost++;
                if ($result['status'] === 'broken') $broken++;
            }

            // Polite delay between requests
            usleep(500000); // 0.5 seconds
        }

        // Take a snapshot after health check
        $backlinkService->takeSnapshot($project);

        Log::info("Backlink health check completed for {$project->name}: checked={$checked}, lost={$lost}, broken={$broken}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Backlink health check failed for project {$this->projectId}: {$exception->getMessage()}");
    }
}
