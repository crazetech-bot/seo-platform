<?php

namespace App\Services\InternalLinks;

use App\Models\InternalLink;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class LinkCrawlerService
{
    protected array $visited = [];
    protected array $pageData = [];
    protected array $allLinks = [];
    protected int $delayMs = 1000;

    /**
     * Crawl the entire site and map all internal links.
     */
    public function crawl(InternalLinkProject $project): void
    {
        $this->visited = [];
        $this->pageData = [];
        $this->allLinks = [];

        $domain = $this->normalizeDomain($project->domain);
        $startUrl = 'https://' . $domain;

        $excludePatterns = array_filter(
            explode("\n", $project->exclude_patterns ?? '')
        );

        // BFS crawl
        $queue = [['url' => $startUrl, 'depth' => 0]];
        $queued = [$this->normalizeUrl($startUrl) => true];
        $crawledCount = 0;

        while (!empty($queue) && $crawledCount < $project->max_pages) {
            $item = array_shift($queue);
            $url = $item['url'];
            $depth = $item['depth'];
            $normalizedUrl = $this->normalizeUrl($url);

            if (isset($this->visited[$normalizedUrl])) {
                continue;
            }

            if ($depth > $project->max_depth) {
                continue;
            }

            // Check exclude patterns
            if ($this->isExcluded($url, $excludePatterns)) {
                continue;
            }

            $this->visited[$normalizedUrl] = true;

            // Crawl the page
            $pageResult = $this->crawlPage($url);
            if (!$pageResult) {
                continue;
            }

            $crawledCount++;

            // Store page data
            $this->pageData[$normalizedUrl] = [
                'url' => $normalizedUrl,
                'title' => $pageResult['title'] ?? '',
                'word_count' => $pageResult['word_count'] ?? 0,
                'http_status' => $pageResult['http_status'] ?? 200,
                'depth' => $depth,
            ];

            // Process discovered links
            foreach ($pageResult['links'] as $link) {
                $targetNormalized = $this->normalizeUrl($link['href']);

                // Only process internal links
                if (!$this->isInternalLink($link['href'], $domain)) {
                    continue;
                }

                // Store the link
                $this->allLinks[] = [
                    'project_id' => $project->id,
                    'source_url' => $normalizedUrl,
                    'target_url' => $targetNormalized,
                    'anchor_text' => mb_substr($link['anchor_text'] ?? '', 0, 1000),
                    'anchor_type' => $link['anchor_type'] ?? 'text',
                    'is_follow' => $link['is_follow'] ?? true,
                    'link_position' => $link['link_position'] ?? 'content',
                    'source_page_title' => mb_substr($pageResult['title'] ?? '', 0, 500),
                    'discovered_at' => now(),
                ];

                // Queue unvisited internal URLs
                if (!isset($queued[$targetNormalized]) && !isset($this->visited[$targetNormalized])) {
                    $queue[] = ['url' => $targetNormalized, 'depth' => $depth + 1];
                    $queued[$targetNormalized] = true;
                }
            }

            // Update progress
            $project->update([
                'pages_crawled' => $crawledCount,
                'links_found' => count($this->allLinks),
            ]);

            // Rate limit
            if ($this->delayMs > 0) {
                usleep($this->delayMs * 1000);
            }
        }

        // Batch store all links
        $this->storeLinks($project);

        // Calculate page-level stats
        $this->calculatePageStats($project);

        Log::info("Link crawl completed for {$project->domain}: {$crawledCount} pages, " . count($this->allLinks) . " links");
    }

    /**
     * Crawl a single page and extract all link data.
     */
    protected function crawlPage(string $url): ?array
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'SEOPlatformBot/1.0 (+https://seo-platform.local/bot)',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->withOptions([
                    'allow_redirects' => ['max' => 5, 'track_redirects' => true],
                ])
                ->get($url);

            $contentType = $response->header('Content-Type') ?? '';
            if (!str_contains($contentType, 'text/html') && !str_contains($contentType, 'xhtml')) {
                return null;
            }

            $body = $response->body();
            $crawler = new Crawler($body, $url);

            // Extract title
            $title = '';
            try {
                $title = $crawler->filter('title')->first()->text('');
            } catch (\Exception $e) {}

            // Extract word count
            $wordCount = 0;
            try {
                $bodyText = $crawler->filter('body')->first()->text('');
                $wordCount = str_word_count(strip_tags($bodyText));
            } catch (\Exception $e) {}

            // Extract all <a> tags
            $links = [];
            $crawler->filter('a[href]')->each(function (Crawler $node) use (&$links, $url) {
                $href = $node->attr('href');
                if (!$href || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                    return;
                }

                // Resolve relative URLs
                $resolvedUrl = $this->resolveUrl($href, $url);
                if (!$resolvedUrl) {
                    return;
                }

                // Determine anchor type
                $anchorType = 'text';
                try {
                    if ($node->filter('img')->count() > 0) {
                        $anchorType = 'image';
                    } elseif ($node->nodeName() === 'button' || $node->attr('role') === 'button') {
                        $anchorType = 'button';
                    }
                } catch (\Exception $e) {}

                // Determine link position by traversing parent elements
                $linkPosition = $this->determineLinkPosition($node);

                // Check rel attribute
                $rel = strtolower($node->attr('rel') ?? '');
                $isFollow = !str_contains($rel, 'nofollow');

                $anchorText = trim($node->text(''));

                $links[] = [
                    'href' => $resolvedUrl,
                    'anchor_text' => $anchorText,
                    'anchor_type' => $anchorType,
                    'is_follow' => $isFollow,
                    'link_position' => $linkPosition,
                ];
            });

            return [
                'title' => $title,
                'word_count' => $wordCount,
                'http_status' => $response->status(),
                'links' => $links,
            ];
        } catch (\Exception $e) {
            Log::warning("Failed to crawl {$url}: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Determine link position in the DOM.
     */
    protected function determineLinkPosition(Crawler $node): string
    {
        try {
            $domNode = $node->getNode(0);
            $parent = $domNode;

            while ($parent = $parent->parentNode) {
                if (!($parent instanceof \DOMElement)) continue;
                $tagName = strtolower($parent->tagName);

                if ($tagName === 'nav' || $tagName === 'header') return 'nav';
                if ($tagName === 'footer') return 'footer';
                if ($tagName === 'aside') return 'sidebar';
            }
        } catch (\Exception $e) {}

        return 'content';
    }

    /**
     * Store all discovered links in the database.
     */
    protected function storeLinks(InternalLinkProject $project): void
    {
        // Clear existing links for this project
        InternalLink::where('project_id', $project->id)->delete();

        // Batch insert
        $chunks = array_chunk($this->allLinks, 500);
        foreach ($chunks as $chunk) {
            InternalLink::insert(array_map(function ($link) {
                return array_merge($link, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }, $chunk));
        }
    }

    /**
     * Calculate page-level statistics after crawl completes.
     */
    protected function calculatePageStats(InternalLinkProject $project): void
    {
        // Clear existing pages
        InternalLinkPage::where('project_id', $project->id)->delete();

        // Get all unique URLs from links
        $allUrls = collect($this->allLinks)
            ->pluck('source_url')
            ->merge(collect($this->allLinks)->pluck('target_url'))
            ->unique();

        // Calculate BFS depth from homepage
        $domain = $this->normalizeDomain($project->domain);
        $homepageUrl = $this->normalizeUrl('https://' . $domain);
        $depthMap = $this->calculateDepths($homepageUrl);

        foreach ($allUrls as $url) {
            $inboundLinks = collect($this->allLinks)->where('target_url', $url);
            $outboundLinks = collect($this->allLinks)->where('source_url', $url);

            $inboundCount = $inboundLinks->count();
            $outboundCount = $outboundLinks->count();
            $uniqueInbound = $inboundLinks->pluck('source_url')->unique()->count();
            $uniqueOutbound = $outboundLinks->pluck('target_url')->unique()->count();

            $isHomepage = ($url === $homepageUrl);
            $isOrphan = ($inboundCount === 0 && !$isHomepage);
            $isSink = ($outboundCount === 0);

            $pageInfo = $this->pageData[$url] ?? [];

            InternalLinkPage::create([
                'project_id' => $project->id,
                'url' => $url,
                'title' => $pageInfo['title'] ?? null,
                'inbound_links_count' => $inboundCount,
                'outbound_links_count' => $outboundCount,
                'unique_inbound_count' => $uniqueInbound,
                'unique_outbound_count' => $uniqueOutbound,
                'is_orphan' => $isOrphan,
                'is_sink' => $isSink,
                'depth_from_homepage' => $depthMap[$url] ?? 99,
                'word_count' => $pageInfo['word_count'] ?? 0,
                'http_status' => $pageInfo['http_status'] ?? 0,
                'last_crawled_at' => isset($this->visited[$url]) ? now() : null,
            ]);
        }
    }

    /**
     * Calculate BFS depth from homepage for all pages.
     */
    protected function calculateDepths(string $homepageUrl): array
    {
        $depthMap = [$homepageUrl => 0];
        $queue = [$homepageUrl];

        // Build adjacency list from links
        $adjacency = [];
        foreach ($this->allLinks as $link) {
            $adjacency[$link['source_url']][] = $link['target_url'];
        }

        while (!empty($queue)) {
            $current = array_shift($queue);
            $currentDepth = $depthMap[$current];

            foreach ($adjacency[$current] ?? [] as $target) {
                if (!isset($depthMap[$target])) {
                    $depthMap[$target] = $currentDepth + 1;
                    $queue[] = $target;
                }
            }
        }

        return $depthMap;
    }

    /**
     * Normalize a URL: lowercase, strip fragment, strip trailing slash, remove UTM params.
     */
    public function normalizeUrl(string $url): string
    {
        // Strip fragment
        $url = preg_replace('/#.*$/', '', $url);

        // Parse URL
        $parts = parse_url($url);
        if (!$parts || !isset($parts['host'])) {
            return strtolower(rtrim($url, '/'));
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);
        $path = rtrim($parts['path'] ?? '/', '/') ?: '/';

        // Remove UTM and tracking params
        $query = '';
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $params);
            $filtered = array_filter($params, function ($key) {
                return !str_starts_with($key, 'utm_') && !in_array($key, ['ref', 'fbclid', 'gclid']);
            }, ARRAY_FILTER_USE_KEY);
            if (!empty($filtered)) {
                ksort($filtered);
                $query = '?' . http_build_query($filtered);
            }
        }

        return "{$scheme}://{$host}{$path}{$query}";
    }

    /**
     * Normalize domain string.
     */
    protected function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');
        return $domain;
    }

    /**
     * Check if a URL is internal to the given domain.
     */
    protected function isInternalLink(string $url, string $domain): bool
    {
        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['host'])) {
            return false;
        }
        $host = strtolower($parsed['host']);
        return $host === $domain || str_ends_with($host, '.' . $domain);
    }

    /**
     * Resolve a relative URL to absolute.
     */
    protected function resolveUrl(string $href, string $baseUrl): ?string
    {
        // Already absolute
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $baseParts = parse_url($baseUrl);
        if (!$baseParts) return null;

        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? '';

        if (str_starts_with($href, '//')) {
            return $scheme . ':' . $href;
        }

        if (str_starts_with($href, '/')) {
            return "{$scheme}://{$host}{$href}";
        }

        // Relative path
        $basePath = $baseParts['path'] ?? '/';
        $baseDir = rtrim(dirname($basePath), '/');
        return "{$scheme}://{$host}{$baseDir}/{$href}";
    }

    /**
     * Check if URL matches any exclude pattern.
     */
    protected function isExcluded(string $url, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            $pattern = trim($pattern);
            if (empty($pattern)) continue;
            if (str_contains($url, $pattern)) {
                return true;
            }
        }
        return false;
    }
}
