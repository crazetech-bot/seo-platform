<?php

namespace App\Services\Schema;

use App\Models\SchemaDetection;
use App\Models\SchemaProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class SchemaDetectionService
{
    protected const MAX_PAGES = 200;
    protected const DELAY_MS = 1000;

    protected array $visited = [];

    /**
     * Scan all pages on the project domain using BFS crawl.
     */
    public function scanProject(SchemaProject $project): void
    {
        $this->visited = [];

        $domain = $this->normalizeDomain($project->domain);
        $startUrl = 'https://' . $domain;

        $queue = [$startUrl];
        $queued = [$this->normalizeUrl($startUrl) => true];
        $pagesScanned = 0;
        $schemasFound = 0;

        // Clear previous detections for this project
        SchemaDetection::where('project_id', $project->id)->delete();

        while (!empty($queue) && $pagesScanned < self::MAX_PAGES) {
            $url = array_shift($queue);
            $normalizedUrl = $this->normalizeUrl($url);

            if (isset($this->visited[$normalizedUrl])) {
                continue;
            }

            $this->visited[$normalizedUrl] = true;

            try {
                $result = $this->scanPage($project, $normalizedUrl);
                $pagesScanned++;

                $schemasFound += count($result['schemas'] ?? []);

                // Enqueue discovered internal URLs
                foreach ($result['internal_urls'] ?? [] as $discoveredUrl) {
                    $normalizedDiscovered = $this->normalizeUrl($discoveredUrl);

                    if (!isset($queued[$normalizedDiscovered]) && !isset($this->visited[$normalizedDiscovered])) {
                        $queue[] = $normalizedDiscovered;
                        $queued[$normalizedDiscovered] = true;
                    }
                }

                // Update progress
                $project->update([
                    'pages_scanned' => $pagesScanned,
                    'schemas_found' => $schemasFound,
                ]);
            } catch (\Exception $e) {
                Log::warning("Schema scan failed for {$normalizedUrl}: {$e->getMessage()}");
            }

            // Rate limit: 1 request per second
            if (!empty($queue) && $pagesScanned < self::MAX_PAGES) {
                usleep(self::DELAY_MS * 1000);
            }
        }

        $project->update([
            'pages_scanned' => $pagesScanned,
            'schemas_found' => $schemasFound,
            'last_scanned_at' => now(),
            'status' => 'completed',
        ]);

        Log::info("Schema scan completed for {$project->domain}: {$pagesScanned} pages, {$schemasFound} schemas");
    }

    /**
     * Scan a single page for schema markup and return discovered internal URLs.
     *
     * @return array{schemas: array, internal_urls: string[]}
     */
    public function scanPage(SchemaProject $project, string $url): array
    {
        $domain = $this->normalizeDomain($project->domain);
        $schemas = [];
        $internalUrls = [];

        $response = Http::timeout(30)
            ->withHeaders([
                'User-Agent' => 'SEOPlatformBot/1.0 (+https://seo-platform.local/bot)',
                'Accept' => 'text/html,application/xhtml+xml',
            ])
            ->withOptions([
                'allow_redirects' => ['max' => 5, 'track_redirects' => true],
            ])
            ->get($url);

        if (!$response->successful()) {
            Log::warning("Schema scan HTTP {$response->status()} for {$url}");
            return ['schemas' => [], 'internal_urls' => []];
        }

        $contentType = $response->header('Content-Type') ?? '';
        if (!str_contains($contentType, 'text/html') && !str_contains($contentType, 'xhtml')) {
            return ['schemas' => [], 'internal_urls' => []];
        }

        $body = $response->body();
        $crawler = new Crawler($body, $url);

        // Extract page title
        $pageTitle = '';
        try {
            $pageTitle = $crawler->filter('title')->first()->text('');
        } catch (\Exception $e) {
        }

        // 1. Extract JSON-LD schemas
        try {
            $crawler->filter('script[type="application/ld+json"]')->each(
                function (Crawler $node) use ($project, $url, $pageTitle, &$schemas) {
                    $jsonText = trim($node->text(''));
                    if (empty($jsonText)) {
                        return;
                    }

                    try {
                        $data = json_decode($jsonText, true, 512, JSON_THROW_ON_ERROR);
                    } catch (\JsonException $e) {
                        Log::warning("Invalid JSON-LD on {$url}: {$e->getMessage()}");
                        return;
                    }

                    $parsedSchemas = $this->flattenSchemaData($data);

                    foreach ($parsedSchemas as $schema) {
                        $schemaType = $this->extractSchemaType($schema);
                        $rawJson = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                        $detection = SchemaDetection::create([
                            'project_id' => $project->id,
                            'page_url' => $url,
                            'page_title' => mb_substr($pageTitle, 0, 500),
                            'schema_type' => $schemaType,
                            'raw_json' => $rawJson,
                            'detected_at' => now(),
                        ]);

                        $schemas[] = $detection;
                    }
                }
            );
        } catch (\Exception $e) {
            Log::warning("Error extracting JSON-LD from {$url}: {$e->getMessage()}");
        }

        // 2. Detect Microdata (itemscope/itemtype)
        try {
            $crawler->filter('[itemscope][itemtype]')->each(
                function (Crawler $node) use ($project, $url, $pageTitle, &$schemas) {
                    $itemType = $node->attr('itemtype') ?? '';
                    if (empty($itemType)) {
                        return;
                    }

                    // Extract the type name from the schema.org URL
                    $typeName = basename(parse_url($itemType, PHP_URL_PATH) ?: $itemType);

                    $detection = SchemaDetection::create([
                        'project_id' => $project->id,
                        'page_url' => $url,
                        'page_title' => mb_substr($pageTitle, 0, 500),
                        'schema_type' => 'Microdata',
                        'raw_json' => json_encode([
                            'format' => 'Microdata',
                            'itemtype' => $itemType,
                            'type_name' => $typeName,
                        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        'detected_at' => now(),
                    ]);

                    $schemas[] = $detection;
                }
            );
        } catch (\Exception $e) {
            Log::warning("Error detecting Microdata on {$url}: {$e->getMessage()}");
        }

        // 3. Detect RDFa (typeof/property)
        try {
            $crawler->filter('[typeof]')->each(
                function (Crawler $node) use ($project, $url, $pageTitle, &$schemas) {
                    $typeOf = $node->attr('typeof') ?? '';
                    if (empty($typeOf)) {
                        return;
                    }

                    $vocab = $node->attr('vocab') ?? '';

                    $detection = SchemaDetection::create([
                        'project_id' => $project->id,
                        'page_url' => $url,
                        'page_title' => mb_substr($pageTitle, 0, 500),
                        'schema_type' => 'RDFa',
                        'raw_json' => json_encode([
                            'format' => 'RDFa',
                            'typeof' => $typeOf,
                            'vocab' => $vocab,
                        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        'detected_at' => now(),
                    ]);

                    $schemas[] = $detection;
                }
            );
        } catch (\Exception $e) {
            Log::warning("Error detecting RDFa on {$url}: {$e->getMessage()}");
        }

        // 4. Extract internal URLs for BFS crawl
        try {
            $crawler->filter('a[href]')->each(function (Crawler $node) use (&$internalUrls, $url, $domain) {
                $href = $node->attr('href');
                if (!$href || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                    return;
                }

                $resolvedUrl = $this->resolveUrl($href, $url);
                if ($resolvedUrl && $this->isInternalUrl($resolvedUrl, $domain)) {
                    $internalUrls[] = $resolvedUrl;
                }
            });
        } catch (\Exception $e) {
            Log::warning("Error extracting links from {$url}: {$e->getMessage()}");
        }

        return [
            'schemas' => $schemas,
            'internal_urls' => array_unique($internalUrls),
        ];
    }

    /**
     * Flatten schema data, handling @graph arrays and top-level arrays.
     *
     * @return array<int, array>
     */
    protected function flattenSchemaData(array $data): array
    {
        $schemas = [];

        // Handle @graph: array of schemas within a single JSON-LD block
        if (isset($data['@graph']) && is_array($data['@graph'])) {
            foreach ($data['@graph'] as $item) {
                if (is_array($item)) {
                    $schemas[] = $item;
                }
            }
            return $schemas;
        }

        // Handle top-level array of schemas (non-associative array)
        if (array_is_list($data)) {
            foreach ($data as $item) {
                if (is_array($item)) {
                    $schemas[] = $item;
                }
            }
            return $schemas;
        }

        // Single schema object
        $schemas[] = $data;

        return $schemas;
    }

    /**
     * Extract the @type value from a schema array.
     * Handles string types and arrays of types (takes the first).
     */
    public function extractSchemaType(array $data): string
    {
        $type = $data['@type'] ?? 'Unknown';

        if (is_array($type)) {
            return (string) ($type[0] ?? 'Unknown');
        }

        return (string) $type;
    }

    /**
     * Normalize a URL: lowercase host, strip fragments, strip UTM/tracking params, strip trailing slash.
     */
    public function normalizeUrl(string $url): string
    {
        // Strip fragment
        $url = preg_replace('/#.*$/', '', $url);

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
     * Check if a URL is internal to the given domain.
     */
    public function isInternalUrl(string $url, string $domain): bool
    {
        $parsed = parse_url($url);
        if (!$parsed || !isset($parsed['host'])) {
            return false;
        }

        $host = strtolower($parsed['host']);

        return $host === $domain || str_ends_with($host, '.' . $domain);
    }

    /**
     * Normalize a domain string (strip protocol, trailing slash).
     */
    protected function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');

        return $domain;
    }

    /**
     * Resolve a relative URL to an absolute URL.
     */
    protected function resolveUrl(string $href, string $baseUrl): ?string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $baseParts = parse_url($baseUrl);
        if (!$baseParts) {
            return null;
        }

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
}
