<?php

namespace App\Services;

use App\Models\CrawlBatch;
use App\Models\PageAudit;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use DOMDocument;
use DOMXPath;

class PageCrawlerService
{
    protected array $visited = [];
    protected array $queue = [];
    protected ?CrawlBatch $batch = null;
    protected ?Project $project = null;

    /**
     * Crawl a single page and return parsed data.
     */
    public function crawlPage(string $url): ?array
    {
        $startTime = microtime(true);

        try {
            // Use withOptions to track redirects
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                    'Accept-Encoding' => 'gzip, deflate, br',
                    'Cache-Control' => 'no-cache',
                ])
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 10,
                        'track_redirects' => true,
                    ],
                ])
                ->get($url);

            $responseTime = (int) ((microtime(true) - $startTime) * 1000);
            $body = $response->body();
            $contentType = $response->header('Content-Type') ?? '';

            // Detect WAF/JS challenge pages (Incapsula, Cloudflare, etc.)
            if ($response->successful() && strlen($body) < 5000) {
                $isWafChallenge = str_contains($body, '_Incapsula_Resource')
                    || str_contains($body, 'Incapsula incident')
                    || (str_contains($body, 'cf-browser-verification') && str_contains($body, 'cloudflare'))
                    || (str_contains($body, 'Just a moment') && str_contains($body, 'cf_chl_opt'))
                    || str_contains($body, 'Checking your browser');

                if ($isWafChallenge) {
                    return [
                        'url' => $url,
                        'http_status' => 403,
                        'content_type' => $contentType,
                        'response_time_ms' => $responseTime,
                        'page_size_bytes' => strlen($body),
                        'redirect_chain' => [],
                        'redirect_count' => 0,
                        'response_headers' => [],
                        'is_html' => false,
                        'waf_blocked' => true,
                        'error' => 'Site is protected by a WAF/CDN (Incapsula/Cloudflare) that requires JavaScript. Server-side crawling is not possible.',
                    ];
                }
            }

            // Extract redirect chain from Guzzle headers
            $redirectChain = $this->extractRedirectChain($response, $url);
            $redirectCount = count($redirectChain);

            // Extract key response headers
            $responseHeaders = $this->extractResponseHeaders($response);

            // Only parse HTML responses
            if (!str_contains($contentType, 'text/html') && !str_contains($contentType, 'xhtml')) {
                return [
                    'url' => $url,
                    'http_status' => $response->status(),
                    'content_type' => $contentType,
                    'response_time_ms' => $responseTime,
                    'page_size_bytes' => strlen($body),
                    'redirect_chain' => $redirectChain,
                    'redirect_count' => $redirectCount,
                    'response_headers' => $responseHeaders,
                    'is_html' => false,
                ];
            }

            $parsed = $this->parseHtml($body, $url);
            $parsed['url'] = $url;
            $parsed['http_status'] = $response->status();
            $parsed['content_type'] = $contentType;
            $parsed['response_time_ms'] = $responseTime;
            $parsed['page_size_bytes'] = strlen($body);
            $parsed['redirect_chain'] = $redirectChain;
            $parsed['redirect_count'] = $redirectCount;
            $parsed['response_headers'] = $responseHeaders;
            $parsed['is_html'] = true;

            // Generate content hash from visible text
            $parsed['content_hash'] = $this->generateContentHash($body, $url);

            // Compute indexability
            $parsed['is_indexable'] = $this->computeIndexability(
                $parsed['robots_meta'] ?? null,
                $parsed['canonical_url'] ?? null,
                $url,
                $responseHeaders
            );

            return $parsed;

        } catch (\Exception $e) {
            Log::warning("Crawl failed for {$url}: {$e->getMessage()}");

            return [
                'url' => $url,
                'http_status' => 0,
                'content_type' => null,
                'response_time_ms' => (int) ((microtime(true) - $startTime) * 1000),
                'page_size_bytes' => 0,
                'redirect_chain' => [],
                'redirect_count' => 0,
                'response_headers' => [],
                'is_html' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Parse HTML and extract all SEO-relevant elements.
     */
    public function parseHtml(string $html, string $baseUrl): array
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $htmlWithCharset = preg_replace('/<head[^>]*>/i', '$0<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">', $html);
        if (!preg_match('/<head/i', $htmlWithCharset)) {
            $htmlWithCharset = '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">' . $htmlWithCharset;
        }
        $dom->loadHTML($htmlWithCharset, LIBXML_NOERROR | LIBXML_HTML_NOIMPLIED);
        $xpath = new DOMXPath($dom);
        libxml_clear_errors();

        $baseParts = parse_url($baseUrl);
        $baseHost = ($baseParts['scheme'] ?? 'https') . '://' . ($baseParts['host'] ?? '');

        return [
            // Title
            'title' => $this->extractTitle($xpath),
            'title_length' => mb_strlen($this->extractTitle($xpath) ?? ''),

            // Meta description
            'meta_description' => $this->extractMetaContent($xpath, 'description'),
            'meta_description_length' => mb_strlen($this->extractMetaContent($xpath, 'description') ?? ''),

            // Canonical
            'canonical_url' => $this->extractCanonical($xpath),

            // Robots
            'robots_meta' => $this->extractMetaContent($xpath, 'robots'),

            // Headings
            'h1_tags' => $this->extractHeadings($xpath, 'h1'),
            'h2_tags' => $this->extractHeadings($xpath, 'h2'),
            'h3_tags' => $this->extractHeadings($xpath, 'h3'),

            // Content
            'word_count' => $this->countWords($xpath),

            // Images
            'images' => $this->extractImages($xpath, $baseUrl),
            'total_images' => count($this->extractImages($xpath, $baseUrl)),
            'images_without_alt' => $this->countImagesWithoutAlt($xpath),
            'images_with_empty_alt' => $this->countImagesWithEmptyAlt($xpath),

            // Links
            'internal_links' => $this->extractLinks($xpath, $baseHost, true),
            'external_links' => $this->extractLinks($xpath, $baseHost, false),
            'internal_links_count' => count($this->extractLinks($xpath, $baseHost, true)),
            'external_links_count' => count($this->extractLinks($xpath, $baseHost, false)),

            // Schema / Structured Data
            'schema_types' => $this->extractSchemaTypes($xpath),

            // Open Graph
            'has_open_graph' => $this->hasMetaProperty($xpath, 'og:title'),
            'og_title' => $this->extractMetaProperty($xpath, 'og:title'),
            'og_description' => $this->extractMetaProperty($xpath, 'og:description'),
            'og_image' => $this->extractMetaProperty($xpath, 'og:image'),

            // Twitter Cards
            'has_twitter_cards' => $this->hasMetaName($xpath, 'twitter:card'),

            // Technical
            'has_viewport_meta' => $this->hasMetaName($xpath, 'viewport'),
            'charset' => $this->extractCharset($xpath),
            'language' => $this->extractLanguage($dom),
            'has_hreflang' => $this->hasHreflang($xpath),
            'hreflang_tags' => $this->extractHreflang($xpath),
            'is_https' => str_starts_with($baseUrl, 'https://'),

            // Discovered URLs (for crawling)
            'discovered_urls' => $this->extractInternalUrls($xpath, $baseHost, $baseUrl),
        ];
    }

    // ── Extraction Methods ──

    protected function extractTitle(DOMXPath $xpath): ?string
    {
        $nodes = $xpath->query('//title');
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->textContent);
        }
        return null;
    }

    protected function extractMetaContent(DOMXPath $xpath, string $name): ?string
    {
        $nodes = $xpath->query("//meta[@name='{$name}']/@content");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return null;
    }

    protected function extractMetaProperty(DOMXPath $xpath, string $property): ?string
    {
        $nodes = $xpath->query("//meta[@property='{$property}']/@content");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return null;
    }

    protected function hasMetaProperty(DOMXPath $xpath, string $property): bool
    {
        return $xpath->query("//meta[@property='{$property}']")->length > 0;
    }

    protected function hasMetaName(DOMXPath $xpath, string $name): bool
    {
        return $xpath->query("//meta[@name='{$name}']")->length > 0;
    }

    protected function extractCanonical(DOMXPath $xpath): ?string
    {
        $nodes = $xpath->query("//link[@rel='canonical']/@href");
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return null;
    }

    protected function extractHeadings(DOMXPath $xpath, string $tag): array
    {
        $nodes = $xpath->query("//{$tag}");
        $headings = [];
        foreach ($nodes as $node) {
            $text = trim($node->textContent);
            if ($text !== '') {
                $headings[] = $text;
            }
        }
        return $headings;
    }

    protected function countWords(DOMXPath $xpath): int
    {
        // Get text from body, excluding scripts and styles
        $nodes = $xpath->query('//body');
        if ($nodes->length === 0) {
            return 0;
        }

        $body = $nodes->item(0);
        $text = $this->getVisibleText($body);
        $text = preg_replace('/\s+/', ' ', $text);

        return str_word_count(trim($text));
    }

    protected function getVisibleText(\DOMNode $node): string
    {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeName === 'script' || $child->nodeName === 'style' || $child->nodeName === 'noscript') {
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE) {
                $text .= ' ' . $child->textContent;
            } elseif ($child->hasChildNodes()) {
                $text .= ' ' . $this->getVisibleText($child);
            }
        }
        return $text;
    }

    protected function extractImages(DOMXPath $xpath, string $baseUrl): array
    {
        $nodes = $xpath->query('//img');
        $images = [];
        foreach ($nodes as $node) {
            $src = $node->getAttribute('src');
            $alt = $node->getAttribute('alt');
            $images[] = [
                'src' => $this->resolveUrl($src, $baseUrl),
                'alt' => $alt,
                'has_alt' => $node->hasAttribute('alt'),
                'alt_empty' => $node->hasAttribute('alt') && trim($alt) === '',
            ];
        }
        return $images;
    }

    protected function countImagesWithoutAlt(DOMXPath $xpath): int
    {
        return $xpath->query('//img[not(@alt)]')->length;
    }

    protected function countImagesWithEmptyAlt(DOMXPath $xpath): int
    {
        return $xpath->query("//img[@alt='']")->length;
    }

    protected function extractLinks(DOMXPath $xpath, string $baseHost, bool $internal): array
    {
        $nodes = $xpath->query('//a[@href]');
        $links = [];
        foreach ($nodes as $node) {
            $href = trim($node->getAttribute('href'));
            if (empty($href) || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                continue;
            }

            $fullUrl = $this->resolveUrl($href, $baseHost);
            $isInternal = str_starts_with($fullUrl, $baseHost);
            $nofollow = str_contains($node->getAttribute('rel') ?? '', 'nofollow');

            if ($isInternal === $internal) {
                $links[] = [
                    'url' => $fullUrl,
                    'anchor' => trim($node->textContent),
                    'nofollow' => $nofollow,
                ];
            }
        }
        return $links;
    }

    protected function extractSchemaTypes(DOMXPath $xpath): array
    {
        $types = [];

        // JSON-LD
        $scripts = $xpath->query('//script[@type="application/ld+json"]');
        foreach ($scripts as $script) {
            $json = json_decode($script->textContent, true);
            if ($json) {
                if (isset($json['@type'])) {
                    $types[] = $json['@type'];
                }
                if (isset($json['@graph'])) {
                    foreach ($json['@graph'] as $item) {
                        if (isset($item['@type'])) {
                            $types[] = $item['@type'];
                        }
                    }
                }
            }
        }

        // Microdata
        $nodes = $xpath->query('//*[@itemtype]');
        foreach ($nodes as $node) {
            $itemtype = $node->getAttribute('itemtype');
            // Extract type name from full URL
            $parts = explode('/', rtrim($itemtype, '/'));
            $types[] = end($parts);
        }

        return array_unique($types);
    }

    protected function extractCharset(DOMXPath $xpath): ?string
    {
        $nodes = $xpath->query('//meta[@charset]/@charset');
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }

        $nodes = $xpath->query("//meta[@http-equiv='Content-Type']/@content");
        if ($nodes->length > 0) {
            if (preg_match('/charset=([^\s;]+)/i', $nodes->item(0)->nodeValue, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    protected function extractLanguage(DOMDocument $dom): ?string
    {
        $html = $dom->getElementsByTagName('html')->item(0);
        if ($html) {
            return $html->getAttribute('lang') ?: null;
        }
        return null;
    }

    protected function hasHreflang(DOMXPath $xpath): bool
    {
        return $xpath->query("//link[@hreflang]")->length > 0;
    }

    protected function extractHreflang(DOMXPath $xpath): array
    {
        $nodes = $xpath->query("//link[@hreflang]");
        $hreflangs = [];
        foreach ($nodes as $node) {
            $hreflangs[] = [
                'lang' => $node->getAttribute('hreflang'),
                'href' => $node->getAttribute('href'),
            ];
        }
        return $hreflangs;
    }

    protected function extractInternalUrls(DOMXPath $xpath, string $baseHost, string $baseUrl): array
    {
        $nodes = $xpath->query('//a[@href]');
        $urls = [];
        foreach ($nodes as $node) {
            $href = trim($node->getAttribute('href'));
            if (empty($href) || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                continue;
            }
            if (str_contains($node->getAttribute('rel') ?? '', 'nofollow')) {
                continue;
            }

            $fullUrl = $this->resolveUrl($href, $baseHost);
            if (str_starts_with($fullUrl, $baseHost)) {
                // Normalize: remove fragment, trailing slash inconsistencies
                $parsed = parse_url($fullUrl);
                $normalizedUrl = ($parsed['scheme'] ?? 'https') . '://' . $parsed['host']
                    . ($parsed['path'] ?? '/');
                if (!empty($parsed['query'])) {
                    $normalizedUrl .= '?' . $parsed['query'];
                }
                $urls[] = $normalizedUrl;
            }
        }
        return array_unique($urls);
    }

    // ── URL Helpers ──

    protected function resolveUrl(string $href, string $base): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }

        $baseParts = parse_url($base);
        $scheme = $baseParts['scheme'] ?? 'https';
        $host = $baseParts['host'] ?? '';

        if (str_starts_with($href, '//')) {
            return $scheme . ':' . $href;
        }

        if (str_starts_with($href, '/')) {
            return $scheme . '://' . $host . $href;
        }

        // Relative URL
        $basePath = $baseParts['path'] ?? '/';
        $baseDir = substr($basePath, 0, strrpos($basePath, '/') + 1);

        return $scheme . '://' . $host . $baseDir . $href;
    }

    /**
     * Check robots.txt for crawl permission.
     */
    public function checkRobotsTxt(string $domain): array
    {
        try {
            $response = Http::timeout(10)->get(rtrim($domain, '/') . '/robots.txt');

            if ($response->successful()) {
                return $this->parseRobotsTxt($response->body());
            }
        } catch (\Exception $e) {
            Log::info("Could not fetch robots.txt for {$domain}: {$e->getMessage()}");
        }

        return ['allowed' => true, 'disallowed_paths' => [], 'sitemaps' => []];
    }

    public function parseRobotsTxt(string $content): array
    {
        $lines = explode("\n", $content);
        $disallowed = [];
        $sitemaps = [];
        $currentAgent = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line) || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^User-agent:\s*(.+)/i', $line, $m)) {
                $currentAgent = trim($m[1]);
            } elseif (preg_match('/^Disallow:\s*(.+)/i', $line, $m)) {
                if ($currentAgent === '*' || strtolower($currentAgent) === 'seoplatformbot') {
                    $disallowed[] = trim($m[1]);
                }
            } elseif (preg_match('/^Sitemap:\s*(.+)/i', $line, $m)) {
                $sitemaps[] = trim($m[1]);
            }
        }

        return [
            'allowed' => true,
            'disallowed_paths' => $disallowed,
            'sitemaps' => $sitemaps,
        ];
    }

    /**
     * Check if a URL path is allowed by robots.txt rules.
     */
    public function isUrlAllowed(string $urlPath, array $disallowedPaths): bool
    {
        foreach ($disallowedPaths as $pattern) {
            if (str_starts_with($urlPath, $pattern)) {
                return false;
            }
        }
        return true;
    }

    // ── Redirect & Header Helpers ──

    /**
     * Extract redirect chain from Guzzle response with tracked redirects.
     */
    protected function extractRedirectChain($response, string $originalUrl): array
    {
        $chain = [];

        try {
            // Guzzle stores redirect history in X-Guzzle-Redirect-History and X-Guzzle-Redirect-Status-History
            $redirectUrls = $response->header('X-Guzzle-Redirect-History');
            $redirectStatuses = $response->header('X-Guzzle-Redirect-Status-History');

            if ($redirectUrls) {
                $urls = is_array($redirectUrls) ? $redirectUrls : explode(', ', $redirectUrls);
                $statuses = $redirectStatuses
                    ? (is_array($redirectStatuses) ? $redirectStatuses : explode(', ', $redirectStatuses))
                    : [];

                foreach ($urls as $i => $redirectUrl) {
                    $chain[] = [
                        'url' => trim($redirectUrl),
                        'status' => (int) ($statuses[$i] ?? 301),
                    ];
                }
            }
        } catch (\Exception $e) {
            // Silently fail — redirects are supplementary data
        }

        return $chain;
    }

    /**
     * Extract key response headers for SEO analysis.
     */
    protected function extractResponseHeaders($response): array
    {
        $keysToCapture = [
            'x-robots-tag',
            'cache-control',
            'content-security-policy',
            'link',
            'x-frame-options',
            'strict-transport-security',
        ];

        $headers = [];
        foreach ($keysToCapture as $key) {
            $value = $response->header($key);
            if ($value) {
                $headers[$key] = $value;
            }
        }

        return $headers;
    }

    /**
     * Generate MD5 hash of visible text for duplicate content detection.
     */
    protected function generateContentHash(string $html, string $url): ?string
    {
        try {
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $htmlWithCharset = preg_replace('/<head[^>]*>/i', '$0<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">', $html);
            if (!preg_match('/<head/i', $htmlWithCharset)) {
                $htmlWithCharset = '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">' . $htmlWithCharset;
            }
            $dom->loadHTML($htmlWithCharset, LIBXML_NOERROR | LIBXML_HTML_NOIMPLIED);
            $xpath = new DOMXPath($dom);
            libxml_clear_errors();

            $bodyNodes = $xpath->query('//body');
            if ($bodyNodes->length === 0) {
                return null;
            }

            $text = $this->getVisibleText($bodyNodes->item(0));
            $text = preg_replace('/\s+/', ' ', trim($text));

            // Only hash if there's meaningful content (>50 chars)
            if (mb_strlen($text) < 50) {
                return null;
            }

            return md5($text);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Determine if a page is indexable based on robots meta, canonical, and headers.
     */
    protected function computeIndexability(
        ?string $robotsMeta,
        ?string $canonicalUrl,
        string $pageUrl,
        array $responseHeaders
    ): bool {
        // Check robots meta tag for noindex
        if ($robotsMeta && stripos($robotsMeta, 'noindex') !== false) {
            return false;
        }

        // Check X-Robots-Tag header
        $xRobotsTag = $responseHeaders['x-robots-tag'] ?? null;
        if ($xRobotsTag && stripos($xRobotsTag, 'noindex') !== false) {
            return false;
        }

        // Check canonical mismatch (canonical points elsewhere = not indexable for this URL)
        if ($canonicalUrl) {
            $normalizedCanonical = rtrim(strtolower($canonicalUrl), '/');
            $normalizedPage = rtrim(strtolower($pageUrl), '/');
            if ($normalizedCanonical !== $normalizedPage && $normalizedCanonical !== '') {
                return false;
            }
        }

        return true;
    }
}
