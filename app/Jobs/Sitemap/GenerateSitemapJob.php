<?php

namespace App\Jobs\Sitemap;

use App\Models\SitemapProject;
use App\Services\Sitemap\SitemapGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateSitemapJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(
        protected SitemapProject $project,
        protected string $mode = 'generate',
        protected array $options = [],
    ) {}

    public function handle(SitemapGeneratorService $generator): void
    {
        try {
            if ($this->mode === 'fix') {
                $xml = $generator->fixExisting($this->project, $this->options);
            } else {
                $xml = $generator->generateFromCrawl($this->project, $this->options);
            }

            $generator->storeGenerated($this->project, $xml);

            Log::info("Sitemap generated for project {$this->project->id} (mode: {$this->mode})");
        } catch (\Throwable $e) {
            Log::error("Sitemap generation failed for project {$this->project->id}: {$e->getMessage()}");
            throw $e;
        }
    }
}
