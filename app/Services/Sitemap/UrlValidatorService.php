<?php

namespace App\Services\Sitemap;

use App\Models\SitemapCrawlUrl;
use App\Models\SitemapIssue;
use App\Models\SitemapProject;
use App\Models\SitemapUrl;
use App\Services\PageCrawlerService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UrlValidatorService
{
    private array $robotsRules = [];

    public function __construct(
        private PageCrawlerService $crawlerService,
    ) {}

    /**
     * Validate a batch of sitemap URLs.
     */
    public function validateBatch(SitemapProject $project, Collection $sitemapUrls): void
    {
        // Load robots.txt rules once per batch
        if (empty($this->robotsRules)) {
            $this->loadRobotsRules($project->domain);
        }

        foreach ($sitemapUrls as $sitemapUrl) {
            try {
                $this->validateSingleUrl($project, $sitemapUrl);
            } catch (\Throwable $e) {
                Log::warning("Failed to validate URL {$sitemapUrl->url}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Validate a single sitemap URL.
     */
    public function validateSingleUrl(SitemapProject $project, SitemapUrl $sitemapUrl): SitemapCrawlUrl
    {
        $url = $sitemapUrl->url;
        $urlHash = SitemapUrl::urlHash($url);

        // Check robots.txt
        $isBlocked = !$this->isUrlAllowed($url);

        // HTTP request
        $httpStatus = null;
        $responseTime = null;
        $isIndexable = null;
        $canonicalUrl = null;
        $hasCanonicalMismatch = false;
        $isHttps = str_starts_with(strtolower($url), 'https://');
        $contentType = null;
        $robotsMeta = null;
        $isSoft404 = false;
        $redirectTarget = null;

        $startTime = microtime(true);

        try {
            // Try HEAD first
            $response = Http::timeout(15)
                ->withHeaders([
                    'User-Agent' => 'SEOPlatformBot/1.0',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->withOptions(['allow_redirects' => ['track_redirects' => true, 'max' => 5]])
                ->head($url);

            $httpStatus = $response->status();
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $contentType = $response->header('Content-Type') ?? '';

            // Check X-Robots-Tag header
            $xRobotsTag = $response->header('X-Robots-Tag') ?? '';
            if ($xRobotsTag) {
                $robotsMeta = $xRobotsTag;
            }

            // Track redirects
            $redirectHistory = $response->header('X-Guzzle-Redirect-History');
            if ($httpStatus >= 300 && $httpStatus < 400) {
                $redirectTarget = $response->header('Location');
            }

            // For 200 responses, do a GET to check meta tags and content
            if ($httpStatus === 200 && str_contains($contentType, 'text/html')) {
                $getResponse = Http::timeout(15)
                    ->withHeaders(['User-Agent' => 'SEOPlatformBot/1.0'])
                    ->get($url);

                $body = $getResponse->body();

                // Check meta robots
                if (preg_match('/<meta[^>]+name=["\']robots["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $matches)) {
                    $robotsMeta = $matches[1];
                }

                // Check canonical
                if (preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i', $body, $matches)) {
                    $canonicalUrl = $matches[1];
                } elseif (preg_match('/<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\']canonical["\']/i', $body, $matches)) {
                    $canonicalUrl = $matches[1];
                }

                // Check canonical mismatch
                if ($canonicalUrl) {
                    $normalizedCanonical = strtolower(rtrim($canonicalUrl, '/'));
                    $normalizedUrl = strtolower(rtrim($url, '/'));
                    $hasCanonicalMismatch = ($normalizedCanonical !== $normalizedUrl);
                }

                // Check indexability
                $isIndexable = true;
                if ($robotsMeta && (stripos($robotsMeta, 'noindex') !== false)) {
                    $isIndexable = false;
                }
                if ($xRobotsTag && (stripos($xRobotsTag, 'noindex') !== false)) {
                    $isIndexable = false;
                }

                // Soft 404 detection
                $isSoft404 = $this->detectSoft404($body);
            } elseif ($httpStatus === 200) {
                $isIndexable = true;
            }

        } catch (\Throwable $e) {
            Log::warning("HTTP request failed for {$url}: {$e->getMessage()}");
            $httpStatus = null;
            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
        }

        // Store result
        $crawlUrl = SitemapCrawlUrl::updateOrCreate(
            [
                'sitemap_project_id' => $project->id,
                'url_hash' => $urlHash,
            ],
            [
                'sitemap_url_id' => $sitemapUrl->id,
                'url' => $url,
                'http_status' => $httpStatus,
                'is_indexable' => $isIndexable,
                'canonical_url' => $canonicalUrl ? mb_substr($canonicalUrl, 0, 2048) : null,
                'has_canonical_mismatch' => $hasCanonicalMismatch,
                'is_https' => $isHttps,
                'response_time_ms' => $responseTime,
                'content_type' => $contentType,
                'robots_meta' => $robotsMeta,
                'is_blocked_by_robots' => $isBlocked,
                'is_soft_404' => $isSoft404,
                'redirect_target' => $redirectTarget ? mb_substr($redirectTarget, 0, 2048) : null,
                'validated_at' => now(),
            ]
        );

        return $crawlUrl;
    }

    /**
     * Generate issues from validation results.
     */
    public function createIssues(SitemapProject $project): void
    {
        $crawlUrls = $project->crawlUrls()->with('sitemapUrl')->get();

        foreach ($crawlUrls as $crawlUrl) {
            $sitemapUrlId = $crawlUrl->sitemap_url_id;

            // Broken URLs (4xx/5xx)
            if ($crawlUrl->http_status && $crawlUrl->http_status >= 400) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'broken_url',
                    'severity' => 'critical',
                    'title' => "Broken URL (HTTP {$crawlUrl->http_status})",
                    'description' => "This URL returns HTTP {$crawlUrl->http_status} but is included in the sitemap.",
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Remove this URL from the sitemap or fix the page.',
                ]);
            }

            // Unreachable URLs
            if ($crawlUrl->http_status === null) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'broken_url',
                    'severity' => 'critical',
                    'title' => 'Unreachable URL',
                    'description' => 'This URL could not be reached (timeout or connection error).',
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Check if the server is responding and the URL is correct.',
                ]);
            }

            // Redirected URLs
            if ($crawlUrl->http_status && $crawlUrl->http_status >= 300 && $crawlUrl->http_status < 400) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'redirected',
                    'severity' => 'warning',
                    'title' => "Redirected URL (HTTP {$crawlUrl->http_status})",
                    'description' => "This URL redirects to: {$crawlUrl->redirect_target}",
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Update the sitemap to use the final destination URL.',
                ]);
            }

            // Non-indexable URLs
            if ($crawlUrl->is_indexable === false) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'non_indexable',
                    'severity' => 'critical',
                    'title' => 'Noindex URL in sitemap',
                    'description' => 'This URL has a noindex directive but is included in the sitemap — a contradictory signal.',
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Remove the URL from the sitemap or remove the noindex directive.',
                ]);
            }

            // Canonical mismatch
            if ($crawlUrl->has_canonical_mismatch) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'canonical_mismatch',
                    'severity' => 'warning',
                    'title' => 'Canonical URL mismatch',
                    'description' => "The page canonical points to {$crawlUrl->canonical_url} instead of {$crawlUrl->url}",
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Use the canonical URL in the sitemap instead, or fix the canonical tag.',
                ]);
            }

            // Blocked by robots.txt
            if ($crawlUrl->is_blocked_by_robots) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'blocked_by_robots',
                    'severity' => 'critical',
                    'title' => 'URL blocked by robots.txt',
                    'description' => 'This URL is disallowed in robots.txt but included in the sitemap.',
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Remove the URL from the sitemap or update robots.txt to allow it.',
                ]);
            }

            // HTTP (non-HTTPS)
            if ($crawlUrl->is_https === false) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'http_url',
                    'severity' => 'warning',
                    'title' => 'HTTP URL in sitemap',
                    'description' => 'This URL uses HTTP instead of HTTPS.',
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Update to the HTTPS version of this URL.',
                ]);
            }

            // Soft 404
            if ($crawlUrl->is_soft_404) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrlId,
                    'issue_type' => 'soft_404',
                    'severity' => 'warning',
                    'title' => 'Potential soft 404 page',
                    'description' => 'This page returns HTTP 200 but appears to have thin or error content.',
                    'affected_url' => $crawlUrl->url,
                    'recommendation' => 'Verify the page has real content, or return a 404 status and remove from sitemap.',
                ]);
            }
        }

        // Check lastmod issues on sitemap URLs
        $sitemapUrls = $project->urls()->get();
        foreach ($sitemapUrls as $sitemapUrl) {
            if (!$sitemapUrl->lastmod) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrl->id,
                    'issue_type' => 'missing_lastmod',
                    'severity' => 'info',
                    'title' => 'Missing lastmod date',
                    'description' => 'No lastmod date specified for this URL.',
                    'affected_url' => $sitemapUrl->url,
                    'recommendation' => 'Add a lastmod date to help search engines understand content freshness.',
                ]);
            } elseif ($sitemapUrl->lastmod && $sitemapUrl->lastmod->isFuture()) {
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_url_id' => $sitemapUrl->id,
                    'issue_type' => 'invalid_lastmod',
                    'severity' => 'warning',
                    'title' => 'Future lastmod date',
                    'description' => "Lastmod date {$sitemapUrl->lastmod->toDateString()} is in the future.",
                    'affected_url' => $sitemapUrl->url,
                    'recommendation' => 'Correct the lastmod date to reflect when the page was actually last modified.',
                ]);
            }
        }

        // Check for duplicate URLs
        $this->checkDuplicates($project);

        // Check priority distribution
        $this->checkPriorityDistribution($project);

        // Update issue count
        $project->update([
            'total_issues' => $project->issues()->open()->count(),
        ]);
    }

    /**
     * Detect duplicate URLs across sitemaps.
     */
    private function checkDuplicates(SitemapProject $project): void
    {
        $duplicates = SitemapUrl::where('sitemap_project_id', $project->id)
            ->selectRaw('url_hash, COUNT(*) as cnt')
            ->groupBy('url_hash')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($duplicates as $dup) {
            $urls = SitemapUrl::where('sitemap_project_id', $project->id)
                ->where('url_hash', $dup->url_hash)
                ->with('file')
                ->get();

            $first = $urls->first();
            $fileNames = $urls->pluck('file.url')->implode(', ');

            SitemapIssue::create([
                'sitemap_project_id' => $project->id,
                'sitemap_url_id' => $first->id,
                'issue_type' => 'duplicate_url',
                'severity' => $urls->count() > 2 ? 'critical' : 'warning',
                'title' => "Duplicate URL ({$urls->count()} occurrences)",
                'description' => "Found in: {$fileNames}",
                'affected_url' => $first->url,
                'recommendation' => 'Remove duplicate entries — each URL should appear only once across all sitemaps.',
            ]);
        }
    }

    /**
     * Check if all priorities are the same (defeats purpose).
     */
    private function checkPriorityDistribution(SitemapProject $project): void
    {
        $priorities = SitemapUrl::where('sitemap_project_id', $project->id)
            ->whereNotNull('priority')
            ->distinct('priority')
            ->pluck('priority');

        if ($priorities->count() === 1) {
            $val = $priorities->first();
            $severity = $val == 1.0 ? 'warning' : 'info';
            $title = $val == 1.0
                ? 'All URLs have priority 1.0'
                : "All URLs have the same priority ({$val})";

            SitemapIssue::create([
                'sitemap_project_id' => $project->id,
                'issue_type' => 'uniform_priority',
                'severity' => $severity,
                'title' => $title,
                'description' => 'When all URLs have the same priority, the signal becomes meaningless.',
                'recommendation' => 'Vary priority values to indicate relative importance of pages.',
            ]);
        }
    }

    /**
     * Detect soft 404 pages.
     */
    private function detectSoft404(string $body): bool
    {
        $indicators = [
            'page not found',
            'page cannot be found',
            'no results found',
            'nothing found',
            '404 error',
            'not exist',
            'does not exist',
            'no longer available',
            'has been removed',
            'has been deleted',
        ];

        $lowerBody = strtolower($body);
        $wordCount = str_word_count(strip_tags($body));

        // Very thin content is suspicious
        if ($wordCount < 50) {
            foreach ($indicators as $indicator) {
                if (str_contains($lowerBody, $indicator)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Load robots.txt rules for a domain.
     */
    private function loadRobotsRules(string $domain): void
    {
        try {
            $robotsUrl = rtrim($domain, '/') . '/robots.txt';
            $response = Http::timeout(10)->get($robotsUrl);
            if ($response->successful()) {
                $this->robotsRules = $this->crawlerService->parseRobotsTxt($response->body());
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to load robots.txt: {$e->getMessage()}");
            $this->robotsRules = [];
        }
    }

    /**
     * Check if a URL is allowed by robots.txt.
     */
    private function isUrlAllowed(string $url): bool
    {
        if (empty($this->robotsRules)) return true;
        return $this->crawlerService->isUrlAllowed($url, $this->robotsRules);
    }
}
