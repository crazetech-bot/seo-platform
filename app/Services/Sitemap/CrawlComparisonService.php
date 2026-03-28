<?php

namespace App\Services\Sitemap;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Models\SitemapGscComparison;
use App\Models\SitemapProject;
use App\Models\SitemapUrl;
use App\Services\SearchConsoleService;
use Illuminate\Support\Facades\Log;

class CrawlComparisonService
{
    public function __construct(
        private SearchConsoleService $gscService,
    ) {}

    /**
     * Build the three-way comparison: sitemap vs crawl vs GSC.
     */
    public function compare(SitemapProject $project): void
    {
        // Clear previous comparison data
        SitemapGscComparison::where('sitemap_project_id', $project->id)->delete();

        $allUrls = [];

        // 1. Collect sitemap URLs
        $sitemapUrls = SitemapUrl::where('sitemap_project_id', $project->id)
            ->pluck('url')
            ->toArray();

        foreach ($sitemapUrls as $url) {
            $hash = SitemapUrl::urlHash($url);
            $allUrls[$hash] = [
                'url' => $url,
                'in_sitemap' => true,
                'in_crawl' => false,
                'in_gsc' => false,
                'gsc_clicks' => 0,
                'gsc_impressions' => 0,
                'gsc_position' => null,
            ];
        }

        // 2. Collect crawl data (from most recent CrawlBatch)
        $latestBatch = CrawlBatch::where('status', 'completed')
            ->orderByDesc('created_at')
            ->first();

        if ($latestBatch) {
            $crawledUrls = PageAudit::where('crawl_batch_id', $latestBatch->id)
                ->where('http_status', 200)
                ->pluck('url')
                ->toArray();

            foreach ($crawledUrls as $url) {
                $hash = SitemapUrl::urlHash($url);
                if (isset($allUrls[$hash])) {
                    $allUrls[$hash]['in_crawl'] = true;
                } else {
                    $allUrls[$hash] = [
                        'url' => $url,
                        'in_sitemap' => false,
                        'in_crawl' => true,
                        'in_gsc' => false,
                        'gsc_clicks' => 0,
                        'gsc_impressions' => 0,
                        'gsc_position' => null,
                    ];
                }
            }
        }

        // 3. Collect GSC data
        try {
            $user = $project->user;
            if ($user->googleToken) {
                $endDate = now()->subDay()->format('Y-m-d');
                $startDate = now()->subDays(90)->format('Y-m-d');

                $gscData = $this->gscService->fetchAllSearchPerformanceByProperty(
                    $user, $project->domain, $startDate, $endDate, ['page']
                );

                foreach ($gscData as $row) {
                    $url = $row['page'] ?? '';
                    if (!$url) continue;

                    $hash = SitemapUrl::urlHash($url);
                    if (isset($allUrls[$hash])) {
                        $allUrls[$hash]['in_gsc'] = true;
                        $allUrls[$hash]['gsc_clicks'] = (int) ($row['clicks'] ?? 0);
                        $allUrls[$hash]['gsc_impressions'] = (int) ($row['impressions'] ?? 0);
                        $allUrls[$hash]['gsc_position'] = round($row['position'] ?? 0, 2);
                    } else {
                        $allUrls[$hash] = [
                            'url' => $url,
                            'in_sitemap' => false,
                            'in_crawl' => false,
                            'in_gsc' => true,
                            'gsc_clicks' => (int) ($row['clicks'] ?? 0),
                            'gsc_impressions' => (int) ($row['impressions'] ?? 0),
                            'gsc_position' => round($row['position'] ?? 0, 2),
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch GSC data for comparison: {$e->getMessage()}");
        }

        // 4. Classify and store
        foreach ($allUrls as $hash => $data) {
            $classification = $this->classify(
                $data['in_sitemap'],
                $data['in_crawl'],
                $data['in_gsc']
            );

            SitemapGscComparison::create([
                'sitemap_project_id' => $project->id,
                'url' => mb_substr($data['url'], 0, 2048),
                'url_hash' => $hash,
                'in_sitemap' => $data['in_sitemap'],
                'in_crawl' => $data['in_crawl'],
                'in_gsc' => $data['in_gsc'],
                'gsc_clicks' => $data['gsc_clicks'],
                'gsc_impressions' => $data['gsc_impressions'],
                'gsc_position' => $data['gsc_position'],
                'classification' => $classification,
            ]);
        }

        // 5. Create issues for missing URLs with GSC traffic
        $highPriorityMissing = SitemapGscComparison::where('sitemap_project_id', $project->id)
            ->where('in_sitemap', false)
            ->where('in_gsc', true)
            ->where('gsc_impressions', '>', 0)
            ->orderByDesc('gsc_impressions')
            ->limit(50)
            ->get();

        foreach ($highPriorityMissing as $missing) {
            \App\Models\SitemapIssue::create([
                'sitemap_project_id' => $project->id,
                'issue_type' => 'missing_from_sitemap',
                'severity' => $missing->gsc_clicks > 0 ? 'critical' : 'warning',
                'title' => 'Page with GSC traffic missing from sitemap',
                'description' => "This page has {$missing->gsc_impressions} impressions and {$missing->gsc_clicks} clicks in GSC but is not in the sitemap.",
                'affected_url' => $missing->url,
                'recommendation' => 'Add this URL to the sitemap to improve crawl signals.',
            ]);
        }
    }

    /**
     * Classify a URL into one of 7 categories.
     */
    private function classify(bool $inSitemap, bool $inCrawl, bool $inGsc): string
    {
        if ($inSitemap && $inCrawl && $inGsc) return 'all_three';
        if ($inSitemap && $inCrawl && !$inGsc) return 'sitemap_crawl';
        if ($inSitemap && !$inCrawl && $inGsc) return 'sitemap_gsc';
        if (!$inSitemap && $inCrawl && $inGsc) return 'crawl_gsc';
        if ($inSitemap && !$inCrawl && !$inGsc) return 'sitemap_only';
        if (!$inSitemap && $inCrawl && !$inGsc) return 'crawl_only';
        if (!$inSitemap && !$inCrawl && $inGsc) return 'gsc_only';
        return 'missing_all';
    }

    /**
     * Get Venn diagram data.
     */
    public function getVennData(SitemapProject $project): array
    {
        $comparisons = SitemapGscComparison::where('sitemap_project_id', $project->id);

        return [
            'all_three' => (clone $comparisons)->inAllThree()->count(),
            'sitemap_only' => (clone $comparisons)->inSitemapOnly()->count(),
            'crawl_only' => (clone $comparisons)->inCrawlOnly()->count(),
            'gsc_only' => (clone $comparisons)->inGscOnly()->count(),
            'sitemap_crawl' => (clone $comparisons)->sitemapAndCrawl()->count(),
            'sitemap_gsc' => (clone $comparisons)->sitemapAndGsc()->count(),
            'crawl_gsc' => (clone $comparisons)->crawlAndGsc()->count(),
            'total' => (clone $comparisons)->count(),
        ];
    }

    /**
     * Get missing URLs (in crawl/GSC but not sitemap).
     */
    public function getMissingFromSitemap(SitemapProject $project): \Illuminate\Database\Eloquent\Collection
    {
        return SitemapGscComparison::where('sitemap_project_id', $project->id)
            ->where('in_sitemap', false)
            ->where(function ($q) {
                $q->where('in_crawl', true)->orWhere('in_gsc', true);
            })
            ->orderByDesc('gsc_impressions')
            ->get();
    }

    /**
     * Get orphaned URLs (in sitemap but not in crawl).
     */
    public function getOrphanedUrls(SitemapProject $project): \Illuminate\Database\Eloquent\Collection
    {
        return SitemapGscComparison::where('sitemap_project_id', $project->id)
            ->where('in_sitemap', true)
            ->where('in_crawl', false)
            ->get();
    }
}
