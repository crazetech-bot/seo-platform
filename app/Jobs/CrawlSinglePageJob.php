<?php

namespace App\Jobs;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Services\ContentAnalysisService;
use App\Services\OnPageAnalyzerService;
use App\Services\PageCrawlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CrawlSinglePageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;
    public int $timeout = 120;

    public function __construct(
        protected CrawlBatch $batch,
        protected string $url,
    ) {}

    public function handle(
        PageCrawlerService $crawler,
        OnPageAnalyzerService $analyzer,
        ContentAnalysisService $contentAnalyzer,
    ): void {
        $this->batch->markRunning();
        $this->batch->incrementDiscovered(1);
        $project = $this->batch->project;

        try {
            $crawlData = $crawler->crawlPage($this->url);

            if (!$crawlData || !($crawlData['is_html'] ?? false)) {
                $this->batch->incrementFailed();
                $this->batch->markFailed('Page is not HTML or could not be reached.');
                return;
            }

            $urlHash = PageAudit::urlHash($this->url);

            $pageAudit = PageAudit::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'url_hash' => $urlHash,
                ],
                [
                    'crawl_batch_id' => $this->batch->id,
                    'url' => $this->url,
                    'http_status' => $crawlData['http_status'],
                    'content_type' => $crawlData['content_type'],
                    'response_time_ms' => $crawlData['response_time_ms'],
                    'page_size_bytes' => $crawlData['page_size_bytes'],
                    'title' => $crawlData['title'] ?? null,
                    'title_length' => $crawlData['title_length'] ?? 0,
                    'meta_description' => $crawlData['meta_description'] ?? null,
                    'meta_description_length' => $crawlData['meta_description_length'] ?? 0,
                    'canonical_url' => $crawlData['canonical_url'] ?? null,
                    'robots_meta' => $crawlData['robots_meta'] ?? null,
                    'h1_tags' => $crawlData['h1_tags'] ?? [],
                    'h2_tags' => $crawlData['h2_tags'] ?? [],
                    'h3_tags' => $crawlData['h3_tags'] ?? [],
                    'word_count' => $crawlData['word_count'] ?? 0,
                    'readability_score' => $crawlData['readability_score'] ?? null,
                    'total_images' => $crawlData['total_images'] ?? 0,
                    'images_without_alt' => $crawlData['images_without_alt'] ?? 0,
                    'images_with_empty_alt' => $crawlData['images_with_empty_alt'] ?? 0,
                    'internal_links_count' => $crawlData['internal_links_count'] ?? 0,
                    'external_links_count' => $crawlData['external_links_count'] ?? 0,
                    'internal_links' => $crawlData['internal_links'] ?? [],
                    'external_links' => $crawlData['external_links'] ?? [],
                    'schema_types' => $crawlData['schema_types'] ?? [],
                    'has_open_graph' => $crawlData['has_open_graph'] ?? false,
                    'has_twitter_cards' => $crawlData['has_twitter_cards'] ?? false,
                    'og_title' => $crawlData['og_title'] ?? null,
                    'og_description' => $crawlData['og_description'] ?? null,
                    'og_image' => $crawlData['og_image'] ?? null,
                    'has_viewport_meta' => $crawlData['has_viewport_meta'] ?? false,
                    'charset' => $crawlData['charset'] ?? null,
                    'language' => $crawlData['language'] ?? null,
                    'has_hreflang' => $crawlData['has_hreflang'] ?? false,
                    'hreflang_tags' => $crawlData['hreflang_tags'] ?? [],
                    'is_https' => $crawlData['is_https'] ?? false,
                ]
            );

            // Run analysis
            $analyzer->analyze($pageAudit, $crawlData);

            $this->batch->incrementCrawled();
            $this->batch->calculateSummaryScores();
            $this->batch->markCompleted();

            Log::info("Single page audit completed: {$this->url}");

        } catch (\Exception $e) {
            Log::error("Single page crawl failed for {$this->url}: {$e->getMessage()}");
            $this->batch->markFailed($e->getMessage());
            throw $e;
        }
    }
}
