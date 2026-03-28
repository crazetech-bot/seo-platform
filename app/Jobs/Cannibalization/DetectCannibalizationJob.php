<?php

namespace App\Jobs\Cannibalization;

use App\Models\CannibalizationProject;
use App\Services\Cannibalization\CannibalizationDetectorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DetectCannibalizationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;

    public function __construct(
        protected CannibalizationProject $project,
    ) {}

    public function handle(CannibalizationDetectorService $detector): void
    {
        $this->project->markAnalyzing();

        try {
            Log::info("Cannibalization detection started for project {$this->project->id}");

            $detector->detect($this->project);

            $this->project->markCompleted();

            Log::info("Cannibalization detection completed for project {$this->project->id}: {$this->project->total_groups} groups found");
        } catch (\Exception $e) {
            Log::error("Cannibalization detection failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->markFailed($e->getMessage());
            throw $e;
        }
    }
}
