<?php

namespace App\Jobs\InternalLinks;

use App\Models\InternalLinkProject;
use App\Services\InternalLinks\LinkCrawlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CrawlSiteLinksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600; // 60 minutes max

    public function __construct(
        protected InternalLinkProject $project,
    ) {}

    public function handle(LinkCrawlerService $crawler): void
    {
        $this->project->update(['status' => 'crawling', 'error_message' => null]);

        try {
            $crawler->crawl($this->project);

            $this->project->update(['status' => 'analyzing']);

            // Dispatch analysis job
            AnalyzeLinksJob::dispatch($this->project);

            Log::info("Link crawl completed for project {$this->project->id}, dispatching analysis");
        } catch (\Exception $e) {
            Log::error("Link crawl failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 255),
            ]);
            throw $e;
        }
    }
}
