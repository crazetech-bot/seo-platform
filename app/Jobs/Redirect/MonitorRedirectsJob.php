<?php

namespace App\Jobs\Redirect;

use App\Models\RedirectProject;
use App\Services\Redirect\RedirectCrawlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MonitorRedirectsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800;

    public function __construct(
        protected RedirectProject $project,
    ) {}

    public function handle(RedirectCrawlerService $crawler): void
    {
        $this->project->markAnalyzing();

        try {
            Log::info("Redirect analysis started for project {$this->project->id}");

            // 1. Crawl all active redirect rules
            $crawler->crawlRedirects($this->project);

            // 2. Detect chains and loops
            $crawler->detectChains($this->project);

            // 3. Check monitors
            $crawler->checkMonitors($this->project);

            // 4. Update totals
            $this->project->update([
                'total_rules' => $this->project->rules()->count(),
            ]);

            $this->project->markCompleted();
            Log::info("Redirect analysis completed for project {$this->project->id}");

        } catch (\Exception $e) {
            Log::error("Redirect analysis failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->markFailed($e->getMessage());
            throw $e;
        }
    }
}
