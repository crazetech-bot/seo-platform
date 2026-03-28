<?php

namespace App\Services\Sitemap;

use App\Models\PageAudit;
use App\Models\CrawlBatch;
use App\Models\SitemapCrawlUrl;
use App\Models\SitemapProject;
use App\Models\SitemapUrl;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SitemapGeneratorService
{
    /**
     * Generate a sitemap from crawl data.
     */
    public function generateFromCrawl(SitemapProject $project, array $options = []): string
    {
        $autoDepthPriority = $options['auto_priority'] ?? true;
        $autoChangefreq = $options['auto_changefreq'] ?? true;
        $includeLastmod = $options['include_lastmod'] ?? true;
        $maxUrlsPerFile = $options['max_urls_per_file'] ?? 50000;
        $excludePatterns = array_filter(explode("\n", $options['exclude_patterns'] ?? ''));
        $includePatterns = array_filter(explode("\n", $options['include_patterns'] ?? ''));

        // Get indexable URLs from crawl data
        $latestBatch = CrawlBatch::where('status', 'completed')
            ->orderByDesc('created_at')
            ->first();

        if (!$latestBatch) {
            return $this->buildUrlsetXml([]);
        }

        $query = PageAudit::where('crawl_batch_id', $latestBatch->id)
            ->where('http_status', 200);

        $pages = $query->get();
        $urls = [];

        foreach ($pages as $page) {
            $url = $page->url;

            // Check exclude patterns
            $excluded = false;
            foreach ($excludePatterns as $pattern) {
                $pattern = trim($pattern);
                if ($pattern && str_contains($url, $pattern)) {
                    $excluded = true;
                    break;
                }
            }
            if ($excluded) continue;

            // Check include patterns (if set, URL must match at least one)
            if (!empty($includePatterns)) {
                $included = false;
                foreach ($includePatterns as $pattern) {
                    $pattern = trim($pattern);
                    if ($pattern && str_contains($url, $pattern)) {
                        $included = true;
                        break;
                    }
                }
                if (!$included) continue;
            }

            $entry = ['loc' => $url];

            if ($includeLastmod) {
                $entry['lastmod'] = $page->updated_at?->toW3cString() ?? now()->toW3cString();
            }

            if ($autoDepthPriority) {
                $depth = substr_count(parse_url($url, PHP_URL_PATH) ?? '/', '/') - 1;
                $entry['priority'] = match(true) {
                    $depth <= 0 => '1.0',
                    $depth === 1 => '0.8',
                    $depth === 2 => '0.6',
                    default => '0.4',
                };
            }

            if ($autoChangefreq) {
                $path = parse_url($url, PHP_URL_PATH) ?? '/';
                $entry['changefreq'] = match(true) {
                    $path === '/' => 'daily',
                    str_contains($path, '/blog') || str_contains($path, '/news') => 'monthly',
                    str_contains($path, '/category') || str_contains($path, '/tag') => 'weekly',
                    default => 'monthly',
                };
            }

            $urls[] = $entry;
        }

        // Split if needed
        if (count($urls) > $maxUrlsPerFile) {
            return $this->generateSitemapIndex($project, $urls, $maxUrlsPerFile);
        }

        return $this->buildUrlsetXml($urls);
    }

    /**
     * Fix an existing sitemap by removing problem URLs.
     */
    public function fixExisting(SitemapProject $project, array $options = []): string
    {
        $removeBroken = $options['remove_broken'] ?? true;
        $removeNoindex = $options['remove_noindex'] ?? true;
        $removeBlocked = $options['remove_blocked'] ?? true;
        $fixHttp = $options['fix_http'] ?? true;
        $removeDuplicates = $options['remove_duplicates'] ?? true;
        $removeRedirects = $options['remove_redirects'] ?? false;

        $urls = [];
        $seen = [];

        $sitemapUrls = $project->urls()->with('crawlUrl')->get();

        foreach ($sitemapUrls as $sitemapUrl) {
            $crawlUrl = $sitemapUrl->crawlUrl;
            $url = $sitemapUrl->url;

            // Skip broken
            if ($removeBroken && $crawlUrl && $crawlUrl->http_status && $crawlUrl->http_status >= 400) {
                continue;
            }

            // Skip noindex
            if ($removeNoindex && $crawlUrl && $crawlUrl->is_indexable === false) {
                continue;
            }

            // Skip blocked
            if ($removeBlocked && $crawlUrl && $crawlUrl->is_blocked_by_robots) {
                continue;
            }

            // Skip redirects
            if ($removeRedirects && $crawlUrl && $crawlUrl->http_status && $crawlUrl->http_status >= 300 && $crawlUrl->http_status < 400) {
                continue;
            }

            // Fix HTTP → HTTPS
            if ($fixHttp && str_starts_with(strtolower($url), 'http://')) {
                $url = 'https://' . substr($url, 7);
            }

            // Skip duplicates
            $hash = SitemapUrl::urlHash($url);
            if ($removeDuplicates && isset($seen[$hash])) {
                continue;
            }
            $seen[$hash] = true;

            $entry = ['loc' => $url];

            if ($sitemapUrl->lastmod) {
                $entry['lastmod'] = $sitemapUrl->lastmod->toW3cString();
            }
            if ($sitemapUrl->changefreq) {
                $entry['changefreq'] = $sitemapUrl->changefreq;
            }
            if ($sitemapUrl->priority !== null) {
                $entry['priority'] = number_format($sitemapUrl->priority, 1);
            }

            $urls[] = $entry;
        }

        return $this->buildUrlsetXml($urls);
    }

    /**
     * Generate a sitemap index with multiple child sitemaps.
     */
    public function generateSitemapIndex(SitemapProject $project, array $allUrls, int $chunkSize = 50000): string
    {
        $chunks = array_chunk($allUrls, $chunkSize);
        $storagePath = "sitemaps/{$project->id}";
        Storage::disk('local')->makeDirectory($storagePath);

        $childSitemaps = [];
        foreach ($chunks as $i => $chunk) {
            $filename = "sitemap-" . ($i + 1) . ".xml";
            $xml = $this->buildUrlsetXml($chunk);
            Storage::disk('local')->put("{$storagePath}/{$filename}", $xml);
            $childSitemaps[] = [
                'loc' => rtrim($project->domain, '/') . "/{$filename}",
                'lastmod' => now()->toW3cString(),
            ];
        }

        // Build index XML
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'sitemapindex');
        $dom->appendChild($root);

        foreach ($childSitemaps as $child) {
            $sitemapEl = $dom->createElement('sitemap');
            $loc = $dom->createElement('loc', htmlspecialchars($child['loc']));
            $sitemapEl->appendChild($loc);
            $lastmod = $dom->createElement('lastmod', $child['lastmod']);
            $sitemapEl->appendChild($lastmod);
            $root->appendChild($sitemapEl);
        }

        $indexXml = $dom->saveXML();
        Storage::disk('local')->put("{$storagePath}/sitemap_index.xml", $indexXml);

        return $indexXml;
    }

    /**
     * Build a urlset XML string.
     */
    public function buildUrlsetXml(array $urls): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
        $dom->appendChild($root);

        foreach ($urls as $urlData) {
            $urlEl = $dom->createElement('url');

            $loc = $dom->createElement('loc', htmlspecialchars($urlData['loc']));
            $urlEl->appendChild($loc);

            if (isset($urlData['lastmod'])) {
                $lastmod = $dom->createElement('lastmod', $urlData['lastmod']);
                $urlEl->appendChild($lastmod);
            }

            if (isset($urlData['changefreq'])) {
                $changefreq = $dom->createElement('changefreq', $urlData['changefreq']);
                $urlEl->appendChild($changefreq);
            }

            if (isset($urlData['priority'])) {
                $priority = $dom->createElement('priority', $urlData['priority']);
                $urlEl->appendChild($priority);
            }

            $root->appendChild($urlEl);
        }

        return $dom->saveXML();
    }

    /**
     * Get the download path for a generated sitemap.
     */
    public function getDownloadPath(SitemapProject $project, string $type = 'sitemap'): ?string
    {
        $storagePath = "sitemaps/{$project->id}";

        if ($type === 'index') {
            $path = "{$storagePath}/sitemap_index.xml";
        } else {
            $path = "{$storagePath}/sitemap.xml";
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->path($path);
        }

        return null;
    }

    /**
     * Store generated XML for download.
     */
    public function storeGenerated(SitemapProject $project, string $xml, string $filename = 'sitemap.xml'): string
    {
        $storagePath = "sitemaps/{$project->id}";
        Storage::disk('local')->makeDirectory($storagePath);
        Storage::disk('local')->put("{$storagePath}/{$filename}", $xml);

        return Storage::disk('local')->path("{$storagePath}/{$filename}");
    }
}
