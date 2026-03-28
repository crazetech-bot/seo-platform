<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\RankTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TrackKeywordRankingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 300;

    public function __construct(
        protected int $projectId,
    ) {}

    public function handle(RankTrackingService $rankTrackingService): void
    {
        $project = Project::findOrFail($this->projectId);

        Log::info("Starting rank tracking for project: {$project->name}");

        $tracked = $rankTrackingService->trackKeywords($project);

        Log::info("Rank tracking completed for {$project->name}: {$tracked} keywords tracked");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Rank tracking failed for project {$this->projectId}: {$exception->getMessage()}");
    }
}
