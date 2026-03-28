<?php

namespace App\Jobs\Content;

use App\Models\ContentProject;
use App\Services\Content\BriefGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateContentBriefJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $backoff = 30;
    public int $timeout = 120;

    public function __construct(
        private int $projectId,
        private array $input
    ) {}

    public function handle(BriefGeneratorService $briefService): void
    {
        $project = ContentProject::find($this->projectId);
        if (!$project) return;

        Log::info("Generating content brief for: {$this->input['keyword']}");

        $brief = $briefService->generateBrief($project, $this->input);

        if ($brief) {
            Log::info("Content brief generated", ['brief_id' => $brief->id]);
        } else {
            Log::warning("Failed to generate content brief for: {$this->input['keyword']}");
        }
    }
}
