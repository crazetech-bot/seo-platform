<?php

namespace App\Services\Sitemap;

use App\Models\SitemapFile;
use App\Models\SitemapProject;
use App\Models\SitemapUrl;
use App\Services\PageCrawlerService;
use App\Services\SearchConsoleService;
use DOMDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SitemapFetcherService
{
    /**
     * Track fetched file URLs to prevent duplicate processing.
     */
    private array $fetchedUrls = [];

    private array $commonLocations = [
        '/sitemap.xml',
        '/sitemap_index.xml',
        '/sitemap-index.xml',
        '/sitemaps/sitemap.xml',
        '/news-sitemap.xml',
        '/video-sitemap.xml',
        '/image-sitemap.xml',
        '/post-sitemap.xml',
        '/page-sitemap.xml',
        '/category-sitemap.xml',
        '/wp-sitemap.xml',
    ];

    public function __construct(
        private PageCrawlerService $crawlerService,
        private SearchConsoleService $gscService,
    ) {}

    /**
     * Discover and fetch all sitemaps for a project.
     */
    public function processProject(SitemapProject $project): void
    {
        $this->fetchedUrls = [];
        $discovered = $this->discoverSitemaps($project);

        foreach ($discovered as $info) {
            $this->fetchAndStore($project, $info['url'], $info['method'], null);
        }

        // Update project totals
        $project->update([
            'total_files' => $project->files()->count(),
            'total_urls' => $project->urls()->count(),
        ]);
    }

    /**
     * Discover sitemaps via robots.txt, common locations, and GSC.
     */
    public function discoverSitemaps(SitemapProject $project): array
    {
        $discovered = [];
        $seen = [];

        // 1. If user provided a specific sitemap URL
        if ($project->sitemap_url) {
            $discovered[] = ['url' => $project->sitemap_url, 'method' => 'manual'];
            $seen[strtolower($project->sitemap_url)] = true;
        }

        // 2. Check robots.txt
        try {
            $robotsUrl = rtrim($project->domain, '/') . '/robots.txt';
            $response = Http::timeout(15)->get($robotsUrl);

            if ($response->successful()) {
                $lines = explode("\n", $response->body());
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (stripos($line, 'Sitemap:') === 0) {
                        $url = trim(substr($line, 8));
                        $key = strtolower($url);
                        if ($url && !isset($seen[$key])) {
                            $discovered[] = ['url' => $url, 'method' => 'robots_txt'];
                            $seen[$key] = true;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch robots.txt for {$project->domain}: {$e->getMessage()}");
        }

        // 3. Check common locations
        $domain = rtrim($project->domain, '/');
        foreach ($this->commonLocations as $path) {
            $url = $domain . $path;
            $key = strtolower($url);
            if (isset($seen[$key])) continue;

            try {
                $response = Http::timeout(10)->head($url);
                if ($response->successful()) {
                    $contentType = $response->header('Content-Type') ?? '';
                    if (str_contains($contentType, 'xml') || str_contains($contentType, 'text/')) {
                        $discovered[] = ['url' => $url, 'method' => 'common_location'];
                        $seen[$key] = true;
                    }
                }
            } catch (\Throwable $e) {
                // Skip unreachable URLs
            }
        }

        // 4. Check GSC if user has a Google token
        try {
            $user = $project->user;
            if ($user->googleToken) {
                $sitemaps = $this->gscService->listSitemapsByProperty($user, $project->domain);
                foreach ($sitemaps as $sm) {
                    $url = $sm['path'] ?? '';
                    $key = strtolower($url);
                    if ($url && !isset($seen[$key])) {
                        $discovered[] = ['url' => $url, 'method' => 'gsc'];
                        $seen[$key] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch GSC sitemaps for {$project->domain}: {$e->getMessage()}");
        }

        return $discovered;
    }

    /**
     * Fetch a sitemap URL, parse it, and store results.
     */
    private function fetchAndStore(SitemapProject $project, string $url, string $method, ?int $parentId): void
    {
        // Deduplicate: skip if this URL was already fetched in this run
        $normalizedUrl = strtolower(rtrim($url, '/'));
        if (isset($this->fetchedUrls[$normalizedUrl])) {
            return;
        }
        $this->fetchedUrls[$normalizedUrl] = true;

        $startTime = microtime(true);

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'SEOPlatformBot/1.0',
                    'Accept' => 'application/xml, text/xml, */*',
                ])
                ->get($url);

            $statusCode = $response->status();
            $body = $response->body();
            $contentType = $response->header('Content-Type') ?? '';
            $sizeBytes = strlen($body);

            // Detect gzip compression
            $isCompressed = false;
            if (substr($body, 0, 2) === "\x1f\x8b") {
                $isCompressed = true;
                $body = @gzdecode($body);
                if ($body === false) {
                    $this->createFileRecord($project, $url, $method, $parentId, $statusCode, $sizeBytes, $contentType, $isCompressed, false, 'Failed to decompress gzip content');
                    return;
                }
            }

            // Check file size limit (50MB uncompressed)
            if (strlen($body) > 52428800) {
                $file = $this->createFileRecord($project, $url, $method, $parentId, $statusCode, $sizeBytes, $contentType, $isCompressed, false, 'Sitemap exceeds 50MB limit');
                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'sitemap_file_id' => $file->id,
                    'issue_type' => 'exceeds_size_limit',
                    'severity' => 'critical',
                    'title' => 'Sitemap exceeds 50MB size limit',
                    'description' => "File size: " . round(strlen($body) / 1048576, 2) . " MB",
                    'affected_url' => $url,
                    'recommendation' => 'Split the sitemap into smaller files using a sitemap index.',
                ]);
                return;
            }

            if (!$response->successful()) {
                $this->createFileRecord($project, $url, $method, $parentId, $statusCode, $sizeBytes, $contentType, $isCompressed, false, "HTTP {$statusCode}");
                return;
            }

            // Parse XML
            $parseErrors = [];
            libxml_use_internal_errors(true);
            $dom = new DOMDocument();
            $loaded = $dom->loadXML($body);
            $xmlErrors = libxml_get_errors();
            libxml_clear_errors();

            if (!$loaded) {
                $errorMessages = array_map(fn($e) => trim($e->message), $xmlErrors);
                $this->createFileRecord($project, $url, $method, $parentId, $statusCode, $sizeBytes, $contentType, $isCompressed, false, 'Invalid XML', $errorMessages);

                SitemapIssue::create([
                    'sitemap_project_id' => $project->id,
                    'issue_type' => 'invalid_xml',
                    'severity' => 'critical',
                    'title' => 'Malformed XML in sitemap',
                    'description' => implode('; ', $errorMessages),
                    'affected_url' => $url,
                    'recommendation' => 'Fix the XML syntax errors in this sitemap file.',
                ]);
                return;
            }

            foreach ($xmlErrors as $error) {
                $parseErrors[] = trim($error->message);
            }

            // Determine sitemap type
            $root = $dom->documentElement;
            $rootTag = $root ? $root->localName : '';
            $type = 'urlset';

            if ($rootTag === 'sitemapindex') {
                $type = 'index';
            } elseif ($root) {
                // Detect specialized sitemaps by checking if actual elements exist,
                // not just namespace declarations (most WP sitemaps declare xmlns:image
                // but are regular urlsets with image extensions)
                $newsElements = $dom->getElementsByTagNameNS('http://www.google.com/schemas/sitemap-news/0.9', 'news');
                $videoElements = $dom->getElementsByTagNameNS('http://www.google.com/schemas/sitemap-video/1.1', 'content');

                if ($newsElements->length > 0) {
                    $type = 'news';
                } elseif ($videoElements->length > 0) {
                    $type = 'video';
                }
                // Note: image sitemaps are just regular urlsets with image:image extensions,
                // so we keep type as 'urlset' — the image_count on each URL tracks this
            }

            // Check for missing XML declaration
            if (!str_starts_with(trim($body), '<?xml')) {
                $parseErrors[] = 'Missing XML declaration';
            }

            // Check content type
            if (!str_contains($contentType, 'xml') && !str_contains($contentType, 'text/xml')) {
                $parseErrors[] = "Unexpected content-type: {$contentType}";
            }

            // Detect last modified
            $lastModified = null;
            $lastModHeader = $response->header('Last-Modified');
            if ($lastModHeader) {
                try {
                    $lastModified = new \DateTime($lastModHeader);
                } catch (\Throwable $e) {}
            }

            if ($type === 'index') {
                // Parse sitemap index — extract child sitemap URLs
                $childSitemaps = [];
                $sitemapNodes = $dom->getElementsByTagName('sitemap');
                foreach ($sitemapNodes as $node) {
                    $loc = '';
                    $childLastmod = null;
                    foreach ($node->childNodes as $child) {
                        if ($child->localName === 'loc') $loc = trim($child->textContent);
                        if ($child->localName === 'lastmod') $childLastmod = trim($child->textContent);
                    }
                    if ($loc) {
                        $childSitemaps[] = ['loc' => $loc, 'lastmod' => $childLastmod];
                    }
                }

                $file = $this->createFileRecord(
                    $project, $url, $method, $parentId, $statusCode,
                    $sizeBytes, $contentType, $isCompressed, true, null,
                    $parseErrors, $type, count($childSitemaps), $lastModified
                );

                // Recursively fetch child sitemaps
                foreach ($childSitemaps as $child) {
                    $this->fetchAndStore($project, $child['loc'], 'index_reference', $file->id);
                }
            } else {
                // Parse urlset — extract URLs
                $urlEntries = $this->parseUrlset($dom, $type);

                // Check URL count limit
                if (count($urlEntries) > 50000) {
                    $parseErrors[] = 'Exceeds 50,000 URL limit per sitemap';
                }

                $file = $this->createFileRecord(
                    $project, $url, $method, $parentId, $statusCode,
                    $sizeBytes, $contentType, $isCompressed, true, null,
                    $parseErrors, $type, count($urlEntries), $lastModified
                );

                // Store URLs
                foreach ($urlEntries as $entry) {
                    $urlHash = SitemapUrl::urlHash($entry['loc']);

                    SitemapUrl::updateOrCreate(
                        [
                            'sitemap_project_id' => $project->id,
                            'url_hash' => $urlHash,
                        ],
                        [
                            'sitemap_file_id' => $file->id,
                            'url' => $entry['loc'],
                            'lastmod' => $entry['lastmod'],
                            'changefreq' => $entry['changefreq'],
                            'priority' => $entry['priority'],
                            'image_count' => $entry['image_count'],
                            'video_count' => $entry['video_count'],
                            'news_title' => $entry['news_title'],
                            'news_publication_date' => $entry['news_publication_date'],
                        ]
                    );
                }

                // Issue for URL limit
                if (count($urlEntries) > 50000) {
                    SitemapIssue::create([
                        'sitemap_project_id' => $project->id,
                        'sitemap_file_id' => $file->id,
                        'issue_type' => 'exceeds_url_limit',
                        'severity' => 'critical',
                        'title' => 'Sitemap exceeds 50,000 URL limit',
                        'description' => count($urlEntries) . ' URLs found in a single sitemap file.',
                        'affected_url' => $url,
                        'recommendation' => 'Split into multiple sitemap files and use a sitemap index.',
                    ]);
                }
            }

        } catch (\Throwable $e) {
            Log::error("Failed to fetch sitemap {$url}: {$e->getMessage()}");
            $this->createFileRecord($project, $url, $method, $parentId, null, null, null, false, false, $e->getMessage());
        }
    }

    /**
     * Parse URL entries from a urlset DOM document.
     */
    private function parseUrlset(DOMDocument $dom, string $type): array
    {
        $entries = [];
        $urlNodes = $dom->getElementsByTagName('url');

        foreach ($urlNodes as $node) {
            $entry = [
                'loc' => '',
                'lastmod' => null,
                'changefreq' => null,
                'priority' => null,
                'image_count' => 0,
                'video_count' => 0,
                'news_title' => null,
                'news_publication_date' => null,
            ];

            foreach ($node->childNodes as $child) {
                if ($child->nodeType !== XML_ELEMENT_NODE) continue;

                switch ($child->localName) {
                    case 'loc':
                        $entry['loc'] = trim($child->textContent);
                        break;
                    case 'lastmod':
                        $val = trim($child->textContent);
                        try {
                            $entry['lastmod'] = new \DateTime($val);
                        } catch (\Throwable $e) {
                            $entry['lastmod'] = null;
                        }
                        break;
                    case 'changefreq':
                        $entry['changefreq'] = strtolower(trim($child->textContent));
                        break;
                    case 'priority':
                        $entry['priority'] = (float) trim($child->textContent);
                        break;
                    case 'image':
                        $entry['image_count']++;
                        break;
                    case 'news':
                        // Parse news:news element
                        foreach ($child->childNodes as $newsChild) {
                            if ($newsChild->localName === 'title') {
                                $entry['news_title'] = trim($newsChild->textContent);
                            }
                            if ($newsChild->localName === 'publication_date') {
                                try {
                                    $entry['news_publication_date'] = new \DateTime(trim($newsChild->textContent));
                                } catch (\Throwable $e) {}
                            }
                        }
                        break;
                    case 'video':
                        $entry['video_count']++;
                        break;
                }
            }

            if ($entry['loc']) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * Create a SitemapFile record.
     */
    private function createFileRecord(
        SitemapProject $project,
        string $url,
        string $method,
        ?int $parentId,
        ?int $statusCode,
        ?int $sizeBytes,
        ?string $contentType,
        bool $isCompressed,
        bool $isValid,
        ?string $errorMessage,
        array $parseErrors = [],
        string $type = 'urlset',
        int $urlCount = 0,
        ?\DateTime $lastModified = null,
    ): SitemapFile {
        return SitemapFile::create([
            'sitemap_project_id' => $project->id,
            'url' => $url,
            'type' => $type,
            'parent_id' => $parentId,
            'discovery_method' => $method,
            'http_status' => $statusCode,
            'url_count' => $urlCount,
            'size_bytes' => $sizeBytes,
            'last_modified' => $lastModified,
            'is_valid' => $isValid,
            'error_message' => $errorMessage,
            'parse_errors' => !empty($parseErrors) ? $parseErrors : null,
            'content_type' => $contentType,
            'is_compressed' => $isCompressed,
            'fetched_at' => now(),
        ]);
    }
}
