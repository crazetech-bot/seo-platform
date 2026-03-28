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

class TakeBacklinkSnapshotJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 120;

    public function __construct(
        protected int $projectId,
    ) {}

    public function handle(BacklinkService $backlinkService): void
    {
        $project = Project::findOrFail($this->projectId);

        Log::info("Taking backlink snapshot for project: {$project->name}");

        $snapshot = $backlinkService->takeSnapshot($project);

        Log::info("Backlink snapshot taken for {$project->name}: total={$snapshot->total_backlinks}, domains={$snapshot->referring_domains}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Backlink snapshot failed for project {$this->projectId}: {$exception->getMessage()}");
    }
}
