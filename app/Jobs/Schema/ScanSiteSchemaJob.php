<?php

namespace App\Jobs\Schema;

use App\Models\SchemaProject;
use App\Services\Schema\RichResultService;
use App\Services\Schema\SchemaDetectionService;
use App\Services\Schema\SchemaIssueService;
use App\Services\Schema\SchemaValidatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScanSiteSchemaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function __construct(
        protected SchemaProject $project,
    ) {}

    public function handle(
        SchemaDetectionService $detector,
        SchemaValidatorService $validator,
        RichResultService $richResult,
        SchemaIssueService $issueService,
    ): void {
        $this->project->update(['status' => 'scanning', 'error_message' => null]);

        try {
            // 1. Crawl and detect schemas
            $detector->scanProject($this->project);

            // 2. Validate all detections
            $validator->validateProject($this->project);

            // 3. Check rich result eligibility
            $richResult->checkProject($this->project);

            // 4. Detect issues
            $issueService->detect($this->project);

            // 5. Mark complete
            $this->project->update([
                'status' => 'complete',
                'last_scanned_at' => now(),
            ]);

            Log::info("Schema scan completed for project {$this->project->id}");
        } catch (\Exception $e) {
            Log::error("Schema scan failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 255),
            ]);
            throw $e;
        }
    }
}
