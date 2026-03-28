<?php

namespace App\Jobs\Sitemap;

use App\Models\SitemapProject;
use App\Services\Sitemap\AiSitemapService;
use App\Services\Sitemap\CrawlComparisonService;
use App\Services\Sitemap\HealthScorerService;
use App\Services\Sitemap\SitemapFetcherService;
use App\Services\Sitemap\UrlValidatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeSitemapJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function __construct(
        protected SitemapProject $project,
    ) {}

    public function handle(
        SitemapFetcherService $fetcher,
        UrlValidatorService $validator,
        CrawlComparisonService $comparison,
        HealthScorerService $scorer,
        AiSitemapService $ai,
    ): void {
        $this->project->markFetching();

        try {
            // 1. Discover and fetch all sitemaps
            Log::info("Sitemap analysis: fetching sitemaps for project {$this->project->id}");
            $fetcher->processProject($this->project);

            // 2. Validate URLs in batches of 50
            $this->project->markValidating();
            Log::info("Sitemap analysis: validating URLs for project {$this->project->id}");

            $sitemapUrls = $this->project->urls()->get();
            $chunks = $sitemapUrls->chunk(50);

            foreach ($chunks as $chunk) {
                $validator->validateBatch($this->project, $chunk);
                usleep(200000); // 200ms pause between batches
            }

            // Generate issues from validation results
            $validator->createIssues($this->project);

            // 3. Cross-reference with crawl data and GSC
            $this->project->markComparing();
            Log::info("Sitemap analysis: comparing with crawl/GSC for project {$this->project->id}");
            $comparison->compare($this->project);

            // 4. Calculate health score
            $this->project->markScoring();
            Log::info("Sitemap analysis: scoring for project {$this->project->id}");
            $healthScore = $scorer->calculate($this->project);
            $categories = $scorer->calculateCategoryScores($this->project);
            $scorer->saveSnapshot($this->project, $healthScore, $categories);

            // 5. AI recommendations
            try {
                $issues = $this->project->issues()->open()->get()->toArray();
                $ai->generateImprovementPlan($this->project, $issues, $categories);
                $ai->analyzeStructure($this->project);
            } catch (\Throwable $e) {
                Log::warning("AI analysis skipped for project {$this->project->id}: {$e->getMessage()}");
            }

            // 6. Mark completed
            $this->project->markCompleted($healthScore);
            Log::info("Sitemap analysis completed for project {$this->project->id}, score: {$healthScore}");

        } catch (\Exception $e) {
            Log::error("Sitemap analysis failed for project {$this->project->id}: {$e->getMessage()}");
            $this->project->markFailed($e->getMessage());
            throw $e;
        }
    }
}
