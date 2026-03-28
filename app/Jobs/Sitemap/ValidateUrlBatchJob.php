<?php

namespace App\Jobs\Sitemap;

use App\Models\SitemapProject;
use App\Models\SitemapUrl;
use App\Services\Sitemap\UrlValidatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ValidateUrlBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;
    public int $backoff = 30;

    public function __construct(
        protected SitemapProject $project,
        protected array $urlIds,
    ) {}

    public function handle(UrlValidatorService $validator): void
    {
        $urls = SitemapUrl::whereIn('id', $this->urlIds)->get();
        $validator->validateBatch($this->project, $urls);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("URL batch validation failed for project {$this->project->id}: {$exception->getMessage()}");
    }
}
