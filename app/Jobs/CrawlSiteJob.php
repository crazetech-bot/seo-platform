<?php

namespace App\Jobs;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Services\AiReadinessService;
use App\Services\ContentAnalysisService;
use App\Services\HealthScoreService;
use App\Services\OnPageAnalyzerService;
use App\Services\PageCrawlerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CrawlSiteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 1800; // 30 minutes max

    public function __construct(
        protected CrawlBatch $batch,
    ) {}

    public function handle(
        PageCrawlerService $crawler,
        OnPageAnalyzerService $analyzer,
        ContentAnalysisService $contentAnalyzer,
        AiReadinessService $aiReadiness,
        HealthScoreService $healthScore,
    ): void {
        $this->batch->markRunning();
        $project = $this->batch->project;

        try {
            $domain = rtrim($project->domain, '/');
            $startUrl = $domain;

            // Check robots.txt
            $robotsRules = [];
            if ($this->batch->respect_robots_txt) {
                $robotsInfo = $crawler->checkRobotsTxt($domain);
                $robotsRules = $robotsInfo['disallowed_paths'];
            }

            // BFS crawl
            $queue = [$startUrl];
            $visited = [];
            $depth = 0;
            $depthMap = [$startUrl => 0];

            $this->batch->incrementDiscovered(1);

            while (!empty($queue) && count($visited) < $this->batch->max_pages) {
                $url = array_shift($queue);

                // Skip if already visited
                $urlHash = PageAudit::urlHash($url);
                if (isset($visited[$urlHash])) {
                    continue;
                }

                // Check depth limit
                $currentDepth = $depthMap[$url] ?? 0;
                if ($currentDepth > $this->batch->max_depth) {
                    continue;
                }

                // Check robots.txt
                $urlPath = parse_url($url, PHP_URL_PATH) ?? '/';
                if (!empty($robotsRules) && !$crawler->isUrlAllowed($urlPath, $robotsRules)) {
                    continue;
                }

                $visited[$urlHash] = true;

                // Crawl the page
                $crawlData = $crawler->crawlPage($url);

                if (!$crawlData || !($crawlData['is_html'] ?? false)) {
                    // Check if blocked by WAF — abort entire crawl with message
                    if ($crawlData['waf_blocked'] ?? false) {
                        $this->batch->update([
                            'status' => 'failed',
                            'error_message' => $crawlData['error'] ?? 'Site is protected by a WAF that requires JavaScript execution. Server-side crawling is not possible for this site.',
                            'completed_at' => now(),
                        ]);
                        return;
                    }
                    $this->batch->incrementFailed();
                    continue;
                }

                // Calculate readability if we have content
                if (($crawlData['word_count'] ?? 0) > 0) {
                    // We'd need the full body text; for now store what we have
                    $crawlData['readability_score'] = null;
                }

                // Store the audit record
                $pageAudit = PageAudit::updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'url_hash' => $urlHash,
                    ],
                    [
                        'crawl_batch_id' => $this->batch->id,
                        'url' => $url,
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
                        'content_hash' => $crawlData['content_hash'] ?? null,
                        'redirect_chain' => $crawlData['redirect_chain'] ?? [],
                        'redirect_count' => $crawlData['redirect_count'] ?? 0,
                        'response_headers' => $crawlData['response_headers'] ?? [],
                        'is_indexable' => $crawlData['is_indexable'] ?? true,
                    ]
                );

                // Run the on-page analysis (includes duplicate content + redirect chain checks)
                $analyzer->analyze($pageAudit, $crawlData);

                // Calculate AI readiness score
                $aiScore = $aiReadiness->calculateScore($pageAudit);
                $pageAudit->update(['ai_readiness_score' => $aiScore]);

                $this->batch->incrementCrawled();

                // Discover new URLs
                $discoveredUrls = $crawlData['discovered_urls'] ?? [];
                $newUrls = 0;
                foreach ($discoveredUrls as $newUrl) {
                    $newHash = PageAudit::urlHash($newUrl);
                    if (!isset($visited[$newHash]) && !in_array($newUrl, $queue)) {
                        $queue[] = $newUrl;
                        $depthMap[$newUrl] = $currentDepth + 1;
                        $newUrls++;
                    }
                }
                if ($newUrls > 0) {
                    $this->batch->incrementDiscovered($newUrls);
                }

                // Polite delay between requests
                if ($this->batch->delay_ms > 0) {
                    usleep($this->batch->delay_ms * 1000);
                }
            }

            // Calculate summary scores (includes avg_ai_readiness_score)
            $this->batch->calculateSummaryScores();

            // Calculate overall health score
            $healthScore->calculate($this->batch);

            $this->batch->markCompleted();

            Log::info("Crawl completed for project {$project->id}: {$this->batch->pages_crawled} pages analyzed");

        } catch (\Exception $e) {
            Log::error("Crawl failed for project {$project->id}: {$e->getMessage()}");
            $this->batch->markFailed($e->getMessage());
            throw $e;
        }
    }
}
