<?php

namespace App\Services;

use App\Models\PageAudit;
use App\Models\SeoIssue;
use Illuminate\Support\Facades\DB;

class OnPageAnalyzerService
{
    /**
     * Run full on-page analysis on crawled page data and persist results.
     */
    public function analyze(PageAudit $pageAudit, array $crawlData): PageAudit
    {
        $issues = [];

        // Run all checks
        $issues = array_merge($issues, $this->checkTitle($crawlData));
        $issues = array_merge($issues, $this->checkMetaDescription($crawlData));
        $issues = array_merge($issues, $this->checkHeadings($crawlData));
        $issues = array_merge($issues, $this->checkContent($crawlData));
        $issues = array_merge($issues, $this->checkImages($crawlData));
        $issues = array_merge($issues, $this->checkLinks($crawlData));
        $issues = array_merge($issues, $this->checkSchema($crawlData));
        $issues = array_merge($issues, $this->checkSocialTags($crawlData));
        $issues = array_merge($issues, $this->checkTechnical($crawlData));
        $issues = array_merge($issues, $this->checkDuplicateContent($pageAudit));
        $issues = array_merge($issues, $this->checkRedirectChain($pageAudit));
        $issues = array_merge($issues, $this->checkAiReadiness($crawlData));

        // Calculate scores
        $scores = $this->calculateScores($issues, $crawlData);

        // Count issues by severity
        $criticalCount = count(array_filter($issues, fn($i) => $i['severity'] === 'critical'));
        $warningCount = count(array_filter($issues, fn($i) => $i['severity'] === 'warning'));
        $infoCount = count(array_filter($issues, fn($i) => $i['severity'] === 'info'));

        DB::transaction(function () use ($pageAudit, $issues, $scores, $criticalCount, $warningCount, $infoCount) {
            // Update the audit record with scores
            $pageAudit->update([
                'seo_score' => $scores['seo_score'],
                'content_score' => $scores['content_score'],
                'technical_score' => $scores['technical_score'],
                'total_issues' => count($issues),
                'critical_issues' => $criticalCount,
                'warning_issues' => $warningCount,
                'info_issues' => $infoCount,
                'audited_at' => now(),
            ]);

            // Clear old issues for this audit
            SeoIssue::where('page_audit_id', $pageAudit->id)->delete();

            // Persist new issues
            foreach ($issues as $issue) {
                SeoIssue::create([
                    'page_audit_id' => $pageAudit->id,
                    'project_id' => $pageAudit->project_id,
                    'crawl_batch_id' => $pageAudit->crawl_batch_id,
                    'url' => $pageAudit->url,
                    'issue_code' => $issue['code'],
                    'severity' => $issue['severity'],
                    'category' => $issue['category'],
                    'title' => $issue['title'],
                    'description' => $issue['description'],
                    'recommendation' => $issue['recommendation'],
                    'details' => $issue['details'] ?? null,
                    'impact_score' => $issue['impact_score'],
                ]);
            }
        });

        return $pageAudit->fresh();
    }

    // ══════════════════════════════════════════
    //  TITLE CHECKS
    // ══════════════════════════════════════════

    protected function checkTitle(array $data): array
    {
        $issues = [];
        $title = $data['title'] ?? null;
        $length = $data['title_length'] ?? 0;

        if (empty($title)) {
            $issues[] = [
                'code' => 'missing_title',
                'severity' => 'critical',
                'category' => 'title',
                'title' => 'Missing page title',
                'description' => 'This page has no <title> tag. The title tag is one of the most important on-page SEO elements and directly impacts search rankings and click-through rates.',
                'recommendation' => 'Add a unique, descriptive <title> tag between 30-60 characters that includes your primary target keyword.',
                'impact_score' => 95,
            ];
        } else {
            if ($length < 30) {
                $issues[] = [
                    'code' => 'title_too_short',
                    'severity' => 'warning',
                    'category' => 'title',
                    'title' => 'Title tag is too short',
                    'description' => "The title is only {$length} characters. Short titles don't fully use the available SERP space to communicate value and attract clicks.",
                    'recommendation' => 'Expand the title to 30-60 characters. Include your primary keyword and a compelling value proposition.',
                    'impact_score' => 60,
                    'details' => ['current_title' => $title, 'current_length' => $length],
                ];
            } elseif ($length > 60) {
                $issues[] = [
                    'code' => 'title_too_long',
                    'severity' => 'warning',
                    'category' => 'title',
                    'title' => 'Title tag is too long',
                    'description' => "The title is {$length} characters. Google typically displays the first 50-60 characters, so the rest may be truncated in search results.",
                    'recommendation' => 'Shorten the title to 60 characters or fewer. Place the most important keywords at the beginning.',
                    'impact_score' => 45,
                    'details' => ['current_title' => $title, 'current_length' => $length],
                ];
            }
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  META DESCRIPTION CHECKS
    // ══════════════════════════════════════════

    protected function checkMetaDescription(array $data): array
    {
        $issues = [];
        $desc = $data['meta_description'] ?? null;
        $length = $data['meta_description_length'] ?? 0;

        if (empty($desc)) {
            $issues[] = [
                'code' => 'missing_meta_description',
                'severity' => 'critical',
                'category' => 'meta_description',
                'title' => 'Missing meta description',
                'description' => 'This page has no meta description. Without one, Google will generate a snippet from page content, which may not be the best representation of your page.',
                'recommendation' => 'Add a compelling meta description of 120-160 characters that summarizes the page content and includes a call to action.',
                'impact_score' => 80,
            ];
        } else {
            if ($length < 70) {
                $issues[] = [
                    'code' => 'meta_description_too_short',
                    'severity' => 'warning',
                    'category' => 'meta_description',
                    'title' => 'Meta description is too short',
                    'description' => "The meta description is only {$length} characters. This doesn't use the full SERP snippet space available.",
                    'recommendation' => 'Expand to 120-160 characters for optimal display in search results.',
                    'impact_score' => 40,
                    'details' => ['current_description' => $desc, 'current_length' => $length],
                ];
            } elseif ($length > 160) {
                $issues[] = [
                    'code' => 'meta_description_too_long',
                    'severity' => 'info',
                    'category' => 'meta_description',
                    'title' => 'Meta description may be truncated',
                    'description' => "The meta description is {$length} characters. Google typically shows 150-160 characters in desktop SERPs.",
                    'recommendation' => 'Consider shortening to 160 characters or fewer. Ensure the key message appears within the first 160 characters.',
                    'impact_score' => 25,
                    'details' => ['current_length' => $length],
                ];
            }
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  HEADING CHECKS
    // ══════════════════════════════════════════

    protected function checkHeadings(array $data): array
    {
        $issues = [];
        $h1s = $data['h1_tags'] ?? [];
        $h2s = $data['h2_tags'] ?? [];

        if (empty($h1s)) {
            $issues[] = [
                'code' => 'missing_h1',
                'severity' => 'critical',
                'category' => 'headings',
                'title' => 'Missing H1 heading',
                'description' => 'No H1 tag was found on this page. The H1 is a strong signal to search engines about the main topic of the page.',
                'recommendation' => 'Add exactly one H1 tag that clearly describes the main topic of the page and includes your primary keyword.',
                'impact_score' => 85,
            ];
        } elseif (count($h1s) > 1) {
            $issues[] = [
                'code' => 'multiple_h1',
                'severity' => 'warning',
                'category' => 'headings',
                'title' => 'Multiple H1 headings found',
                'description' => count($h1s) . ' H1 tags were found. While not technically wrong in HTML5, having a single H1 creates a clearer topical focus for search engines.',
                'recommendation' => 'Use a single H1 for the main page topic. Convert additional H1s to H2 or H3 headings.',
                'impact_score' => 45,
                'details' => ['h1_tags' => $h1s],
            ];
        }

        if (empty($h2s)) {
            $issues[] = [
                'code' => 'missing_h2',
                'severity' => 'warning',
                'category' => 'headings',
                'title' => 'No H2 subheadings found',
                'description' => 'Using H2 headings helps structure content for both users and search engines. It improves readability and helps Google understand content hierarchy.',
                'recommendation' => 'Add H2 headings to break up content into logical sections. Include relevant secondary keywords where natural.',
                'impact_score' => 40,
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  CONTENT CHECKS
    // ══════════════════════════════════════════

    protected function checkContent(array $data): array
    {
        $issues = [];
        $wordCount = $data['word_count'] ?? 0;

        if ($wordCount < 100) {
            $issues[] = [
                'code' => 'thin_content',
                'severity' => 'critical',
                'category' => 'content',
                'title' => 'Thin content detected',
                'description' => "Only {$wordCount} words found. Pages with very little content often struggle to rank as Google may not consider them comprehensive enough to satisfy user intent.",
                'recommendation' => 'Expand the content to at least 300 words. Aim for comprehensive coverage of the topic — top-ranking pages typically have 1000+ words.',
                'impact_score' => 85,
                'details' => ['word_count' => $wordCount],
            ];
        } elseif ($wordCount < 300) {
            $issues[] = [
                'code' => 'low_word_count',
                'severity' => 'warning',
                'category' => 'content',
                'title' => 'Content may be too short',
                'description' => "The page has {$wordCount} words. For most topics, this may not be comprehensive enough to compete with thorough resources.",
                'recommendation' => 'Consider expanding to 500+ words with additional relevant information, examples, and details.',
                'impact_score' => 55,
                'details' => ['word_count' => $wordCount],
            ];
        }

        // Readability
        $readability = $data['readability_score'] ?? null;
        if ($readability !== null && $readability < 30) {
            $issues[] = [
                'code' => 'poor_readability',
                'severity' => 'warning',
                'category' => 'content',
                'title' => 'Content readability is low',
                'description' => "Flesch-Kincaid readability score is {$readability}/100. Very complex text can increase bounce rates and reduce engagement.",
                'recommendation' => 'Simplify sentence structure, use shorter paragraphs, and avoid jargon where possible. Aim for a score of 60+.',
                'impact_score' => 35,
                'details' => ['readability_score' => $readability],
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  IMAGE CHECKS
    // ══════════════════════════════════════════

    protected function checkImages(array $data): array
    {
        $issues = [];
        $total = $data['total_images'] ?? 0;
        $noAlt = $data['images_without_alt'] ?? 0;
        $emptyAlt = $data['images_with_empty_alt'] ?? 0;

        if ($total > 0 && $noAlt > 0) {
            $issues[] = [
                'code' => 'images_missing_alt',
                'severity' => ($noAlt > 3) ? 'critical' : 'warning',
                'category' => 'images',
                'title' => "{$noAlt} image(s) missing alt attribute",
                'description' => "{$noAlt} out of {$total} images have no alt attribute. Alt text is important for accessibility and helps search engines understand image content.",
                'recommendation' => 'Add descriptive alt text to all images. Include relevant keywords naturally — don\'t keyword-stuff.',
                'impact_score' => min(80, $noAlt * 15),
                'details' => ['total_images' => $total, 'without_alt' => $noAlt],
            ];
        }

        if ($total === 0) {
            $wordCount = $data['word_count'] ?? 0;
            if ($wordCount > 300) {
                $issues[] = [
                    'code' => 'no_images',
                    'severity' => 'info',
                    'category' => 'images',
                    'title' => 'No images found on page',
                    'description' => 'Content-rich pages without images can have lower engagement. Visual content improves user experience and can appear in image search results.',
                    'recommendation' => 'Add relevant images, diagrams, or infographics to break up text and improve engagement.',
                    'impact_score' => 20,
                ];
            }
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  LINK CHECKS
    // ══════════════════════════════════════════

    protected function checkLinks(array $data): array
    {
        $issues = [];
        $internal = $data['internal_links_count'] ?? 0;
        $external = $data['external_links_count'] ?? 0;

        if ($internal === 0) {
            $issues[] = [
                'code' => 'no_internal_links',
                'severity' => 'critical',
                'category' => 'links',
                'title' => 'No internal links found',
                'description' => 'This page has no links to other pages on your site. Internal linking is crucial for SEO — it helps search engines discover pages, distributes link equity, and establishes content hierarchy.',
                'recommendation' => 'Add 2-5 relevant internal links to related content on your site using descriptive anchor text.',
                'impact_score' => 75,
            ];
        } elseif ($internal < 3) {
            $issues[] = [
                'code' => 'few_internal_links',
                'severity' => 'warning',
                'category' => 'links',
                'title' => 'Very few internal links',
                'description' => "Only {$internal} internal link(s) found. More internal links help distribute page authority and improve crawlability.",
                'recommendation' => 'Add links to related content where it provides value to the reader.',
                'impact_score' => 40,
                'details' => ['internal_links_count' => $internal],
            ];
        }

        if ($external === 0 && ($data['word_count'] ?? 0) > 500) {
            $issues[] = [
                'code' => 'no_external_links',
                'severity' => 'info',
                'category' => 'links',
                'title' => 'No external links found',
                'description' => 'Content without outbound links to authoritative sources can appear less trustworthy. External links to quality sources can improve content credibility.',
                'recommendation' => 'Link to authoritative external sources where they add value for the reader.',
                'impact_score' => 20,
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  SCHEMA / STRUCTURED DATA CHECKS
    // ══════════════════════════════════════════

    protected function checkSchema(array $data): array
    {
        $issues = [];
        $schemas = $data['schema_types'] ?? [];

        if (empty($schemas)) {
            $issues[] = [
                'code' => 'no_structured_data',
                'severity' => 'warning',
                'category' => 'schema',
                'title' => 'No structured data (Schema.org) found',
                'description' => 'This page has no JSON-LD or microdata markup. Structured data helps search engines understand page content and can enable rich snippets in search results.',
                'recommendation' => 'Add relevant JSON-LD structured data (e.g., Article, Product, FAQ, HowTo, Organization) to help search engines understand your content.',
                'impact_score' => 50,
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  SOCIAL TAGS CHECKS
    // ══════════════════════════════════════════

    protected function checkSocialTags(array $data): array
    {
        $issues = [];

        if (!($data['has_open_graph'] ?? false)) {
            $issues[] = [
                'code' => 'missing_open_graph',
                'severity' => 'warning',
                'category' => 'social',
                'title' => 'Missing Open Graph tags',
                'description' => 'No Open Graph tags found. When this page is shared on social media (Facebook, LinkedIn), it may not display with an optimized title, description, and image.',
                'recommendation' => 'Add og:title, og:description, og:image, and og:url meta properties to control social media sharing appearance.',
                'impact_score' => 35,
            ];
        } else {
            if (empty($data['og_image'] ?? null)) {
                $issues[] = [
                    'code' => 'missing_og_image',
                    'severity' => 'info',
                    'category' => 'social',
                    'title' => 'Missing og:image tag',
                    'description' => 'Open Graph tags are present but no og:image is set. Social shares without images get significantly fewer clicks.',
                    'recommendation' => 'Add an og:image tag with a compelling image (recommended: 1200x630px).',
                    'impact_score' => 25,
                ];
            }
        }

        if (!($data['has_twitter_cards'] ?? false)) {
            $issues[] = [
                'code' => 'missing_twitter_cards',
                'severity' => 'info',
                'category' => 'social',
                'title' => 'Missing Twitter Card tags',
                'description' => 'No Twitter Card meta tags found. Adding these ensures your content displays properly when shared on X (Twitter).',
                'recommendation' => 'Add twitter:card, twitter:title, twitter:description, and twitter:image meta tags.',
                'impact_score' => 20,
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  TECHNICAL CHECKS
    // ══════════════════════════════════════════

    protected function checkTechnical(array $data): array
    {
        $issues = [];

        // HTTPS
        if (!($data['is_https'] ?? false)) {
            $issues[] = [
                'code' => 'not_https',
                'severity' => 'critical',
                'category' => 'technical',
                'title' => 'Page is not served over HTTPS',
                'description' => 'This page is served over HTTP. Google uses HTTPS as a ranking signal, and browsers mark HTTP pages as "Not Secure".',
                'recommendation' => 'Migrate to HTTPS by installing an SSL certificate and redirecting HTTP to HTTPS.',
                'impact_score' => 90,
            ];
        }

        // Viewport meta (mobile-friendliness)
        if (!($data['has_viewport_meta'] ?? false)) {
            $issues[] = [
                'code' => 'missing_viewport',
                'severity' => 'critical',
                'category' => 'mobile',
                'title' => 'Missing viewport meta tag',
                'description' => 'No viewport meta tag found. This means the page is likely not optimized for mobile devices. Google uses mobile-first indexing.',
                'recommendation' => 'Add <meta name="viewport" content="width=device-width, initial-scale=1"> to the <head> section.',
                'impact_score' => 90,
            ];
        }

        // Canonical
        if (empty($data['canonical_url'] ?? null)) {
            $issues[] = [
                'code' => 'missing_canonical',
                'severity' => 'warning',
                'category' => 'technical',
                'title' => 'Missing canonical tag',
                'description' => 'No canonical URL specified. Without a canonical tag, search engines may treat URL variations as duplicate content.',
                'recommendation' => 'Add a <link rel="canonical"> tag pointing to the preferred URL of this page.',
                'impact_score' => 55,
            ];
        }

        // Language
        if (empty($data['language'] ?? null)) {
            $issues[] = [
                'code' => 'missing_lang_attribute',
                'severity' => 'info',
                'category' => 'technical',
                'title' => 'Missing lang attribute',
                'description' => 'The HTML tag has no lang attribute. This helps search engines and screen readers understand the page language.',
                'recommendation' => 'Add a lang attribute to the <html> tag (e.g., <html lang="en">).',
                'impact_score' => 20,
            ];
        }

        // Response time
        $responseTime = $data['response_time_ms'] ?? 0;
        if ($responseTime > 3000) {
            $issues[] = [
                'code' => 'slow_response',
                'severity' => 'critical',
                'category' => 'performance',
                'title' => 'Slow server response time',
                'description' => "Server response time is {$responseTime}ms. Google recommends a server response time under 200ms. Slow pages hurt rankings and user experience.",
                'recommendation' => 'Investigate server performance. Consider caching, CDN, optimizing database queries, or upgrading hosting.',
                'impact_score' => 80,
                'details' => ['response_time_ms' => $responseTime],
            ];
        } elseif ($responseTime > 1000) {
            $issues[] = [
                'code' => 'moderate_response_time',
                'severity' => 'warning',
                'category' => 'performance',
                'title' => 'Moderate server response time',
                'description' => "Server response time is {$responseTime}ms. While not critical, faster response times improve user experience and search rankings.",
                'recommendation' => 'Aim for under 500ms. Consider implementing server-side caching.',
                'impact_score' => 40,
                'details' => ['response_time_ms' => $responseTime],
            ];
        }

        // Page size
        $pageSize = $data['page_size_bytes'] ?? 0;
        if ($pageSize > 3 * 1024 * 1024) { // 3MB
            $issues[] = [
                'code' => 'page_too_large',
                'severity' => 'warning',
                'category' => 'performance',
                'title' => 'Page size is very large',
                'description' => 'Page HTML is ' . round($pageSize / 1024) . 'KB. Large pages take longer to download and parse, hurting mobile users especially.',
                'recommendation' => 'Reduce page size by minifying HTML/CSS/JS, optimizing images, and removing unnecessary code.',
                'impact_score' => 50,
                'details' => ['page_size_bytes' => $pageSize],
            ];
        }

        // HTTP status
        $status = $data['http_status'] ?? 0;
        if ($status >= 400 && $status < 500) {
            $issues[] = [
                'code' => 'client_error_status',
                'severity' => 'critical',
                'category' => 'technical',
                'title' => "HTTP {$status} client error",
                'description' => "The page returned HTTP status {$status}. This means the page is not accessible and will not be indexed by search engines.",
                'recommendation' => 'Fix the error: ensure the page exists, check permissions, and verify the URL is correct.',
                'impact_score' => 100,
                'details' => ['http_status' => $status],
            ];
        } elseif ($status >= 500) {
            $issues[] = [
                'code' => 'server_error_status',
                'severity' => 'critical',
                'category' => 'technical',
                'title' => "HTTP {$status} server error",
                'description' => "The page returned HTTP status {$status}. Server errors prevent indexing and damage user trust.",
                'recommendation' => 'Investigate and fix the server-side error immediately.',
                'impact_score' => 100,
                'details' => ['http_status' => $status],
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  DUPLICATE CONTENT CHECKS
    // ══════════════════════════════════════════

    protected function checkDuplicateContent(PageAudit $audit): array
    {
        $issues = [];

        if (empty($audit->content_hash)) {
            return $issues;
        }

        // Find other pages in same project + batch with same content_hash
        $query = PageAudit::where('project_id', $audit->project_id)
            ->where('content_hash', $audit->content_hash)
            ->where('id', '!=', $audit->id);

        if ($audit->crawl_batch_id) {
            $query->where('crawl_batch_id', $audit->crawl_batch_id);
        }

        $duplicates = $query->pluck('url')->toArray();

        if (!empty($duplicates)) {
            $issues[] = [
                'code' => 'duplicate_content_found',
                'severity' => 'critical',
                'category' => 'duplicate_content',
                'title' => 'Duplicate content detected',
                'description' => 'This page has identical content to ' . count($duplicates) . ' other page(s). Duplicate content can confuse search engines about which version to index and dilute ranking signals.',
                'recommendation' => 'Use canonical tags to point to the preferred version, or consolidate duplicate pages. Consider using 301 redirects for unnecessary duplicates.',
                'impact_score' => 85,
                'details' => ['duplicate_urls' => array_slice($duplicates, 0, 10)],
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  REDIRECT CHAIN CHECKS
    // ══════════════════════════════════════════

    protected function checkRedirectChain(PageAudit $audit): array
    {
        $issues = [];
        $redirectCount = $audit->redirect_count ?? 0;
        $redirectChain = $audit->redirect_chain ?? [];

        if ($redirectCount > 4) {
            $issues[] = [
                'code' => 'excessive_redirects',
                'severity' => 'critical',
                'category' => 'redirects',
                'title' => 'Excessive redirect chain (' . $redirectCount . ' hops)',
                'description' => "This URL goes through {$redirectCount} redirects before reaching the final page. Long redirect chains waste crawl budget, slow page load, and dilute link equity.",
                'recommendation' => 'Eliminate unnecessary redirects. Update internal links to point directly to the final destination URL.',
                'impact_score' => 80,
                'details' => ['redirect_chain' => $redirectChain, 'redirect_count' => $redirectCount],
            ];
        } elseif ($redirectCount > 2) {
            $issues[] = [
                'code' => 'long_redirect_chain',
                'severity' => 'warning',
                'category' => 'redirects',
                'title' => 'Redirect chain detected (' . $redirectCount . ' hops)',
                'description' => "This URL passes through {$redirectCount} redirects. Each redirect adds latency and may lose some link equity.",
                'recommendation' => 'Shorten the redirect chain by updating links to point to the final URL. Aim for at most 1 redirect.',
                'impact_score' => 55,
                'details' => ['redirect_chain' => $redirectChain, 'redirect_count' => $redirectCount],
            ];
        }

        // Check for HTTP→HTTP redirects (not upgrading to HTTPS)
        foreach ($redirectChain as $hop) {
            $hopUrl = $hop['url'] ?? '';
            if (str_starts_with($hopUrl, 'http://')) {
                $issues[] = [
                    'code' => 'redirect_not_https',
                    'severity' => 'info',
                    'category' => 'redirects',
                    'title' => 'Redirect chain includes HTTP URL',
                    'description' => "A redirect in the chain goes to an HTTP URL ({$hopUrl}). All redirects should use HTTPS for security.",
                    'recommendation' => 'Update redirect rules to use HTTPS URLs throughout the chain.',
                    'impact_score' => 30,
                    'details' => ['http_url' => $hopUrl],
                ];
                break; // Only flag once
            }
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  AI READINESS CHECKS
    // ══════════════════════════════════════════

    protected function checkAiReadiness(array $data): array
    {
        $issues = [];

        // 1. No schema markup at all
        $schemaTypes = $data['schema_types'] ?? [];
        if (empty($schemaTypes)) {
            $issues[] = [
                'code' => 'no_schema_markup',
                'severity' => 'warning',
                'category' => 'ai_readiness',
                'title' => 'No structured data (schema markup)',
                'description' => 'This page has no JSON-LD or schema.org markup. Structured data helps AI systems and search engines understand page content, entity relationships, and context.',
                'recommendation' => 'Add relevant JSON-LD schema markup (e.g., Article, Product, FAQPage, Organization) to improve AI discoverability and rich snippet eligibility.',
                'impact_score' => 70,
            ];
        }

        // 2. Missing Open Graph tags
        $hasOG = $data['has_open_graph'] ?? false;
        $hasTwitter = $data['has_twitter_cards'] ?? false;
        if (!$hasOG && !$hasTwitter) {
            $issues[] = [
                'code' => 'missing_social_meta',
                'severity' => 'warning',
                'category' => 'ai_readiness',
                'title' => 'No Open Graph or Twitter Card tags',
                'description' => 'This page lacks both Open Graph and Twitter Card meta tags. Social meta tags provide structured summaries that AI assistants and social platforms use to represent your content.',
                'recommendation' => 'Add Open Graph (og:title, og:description, og:image) and Twitter Card meta tags to every page.',
                'impact_score' => 50,
            ];
        }

        // 3. Poor heading structure (no H1, or multiple H1s)
        $h1Count = $data['h1_count'] ?? 0;
        $headings = $data['headings'] ?? [];
        $h2Count = count(array_filter($headings, fn($h) => ($h['level'] ?? '') === 'h2'));
        if ($h1Count === 1 && $h2Count === 0 && !empty($data['word_count']) && $data['word_count'] > 300) {
            $issues[] = [
                'code' => 'flat_heading_structure',
                'severity' => 'info',
                'category' => 'ai_readiness',
                'title' => 'Flat heading hierarchy — no H2 subheadings',
                'description' => 'This page has content but no H2 subheadings to create a clear hierarchy. AI systems rely on heading structure to understand topic organization and extract relevant sections.',
                'recommendation' => 'Break content into logical sections using H2 and H3 subheadings. Use descriptive, question-based headings where appropriate (e.g., "How does X work?").',
                'impact_score' => 40,
            ];
        }

        // 4. Thin content (not enough for AI to extract value)
        $wordCount = $data['word_count'] ?? 0;
        if ($wordCount > 0 && $wordCount < 300) {
            $issues[] = [
                'code' => 'thin_content_ai',
                'severity' => 'warning',
                'category' => 'ai_readiness',
                'title' => 'Thin content — insufficient depth for AI extraction',
                'description' => "This page has only {$wordCount} words. AI systems and LLMs need substantial content to understand topics, generate citations, and provide useful answers to users.",
                'recommendation' => 'Expand the page content to at least 500+ words. Add comprehensive information, FAQs, and contextual details that AI can reference.',
                'impact_score' => 60,
            ];
        }

        // 5. No FAQ / Q&A patterns detected
        $hasQA = false;
        $questionWords = ['what', 'how', 'why', 'when', 'where', 'who', 'which', 'can', 'does', 'is', 'are'];
        foreach ($headings as $heading) {
            $level = $heading['level'] ?? '';
            $text = strtolower($heading['text'] ?? '');
            if (in_array($level, ['h2', 'h3'])) {
                foreach ($questionWords as $qw) {
                    if (str_starts_with($text, $qw . ' ') || str_starts_with($text, $qw . "'")) {
                        $hasQA = true;
                        break 2;
                    }
                }
            }
        }
        // Also check for FAQ schema
        $hasFaqSchema = in_array('FAQPage', $schemaTypes) || in_array('QAPage', $schemaTypes);

        if (!$hasQA && !$hasFaqSchema && $wordCount > 500) {
            $issues[] = [
                'code' => 'no_qa_patterns',
                'severity' => 'info',
                'category' => 'ai_readiness',
                'title' => 'No Q&A patterns detected',
                'description' => 'This page has no question-based headings or FAQ schema. AI assistants heavily favour content structured as questions and answers when generating responses.',
                'recommendation' => 'Add a FAQ section with question-based H2/H3 headings (e.g., "What is…?", "How to…?"). Consider adding FAQPage schema markup for enhanced visibility.',
                'impact_score' => 45,
            ];
        }

        // 6. Page not indexable (AI can't see it)
        // This is checked via crawl data if available
        $robotsMeta = $data['robots_meta'] ?? '';
        if (stripos($robotsMeta, 'noindex') !== false) {
            $issues[] = [
                'code' => 'noindex_ai_invisible',
                'severity' => 'info',
                'category' => 'ai_readiness',
                'title' => 'Page is noindexed — invisible to AI crawlers',
                'description' => 'This page has a noindex directive. Most AI systems (including Google AI Overviews, ChatGPT browse, Perplexity) respect robots directives, meaning this content will not be used in AI-generated answers.',
                'recommendation' => 'If this page contains valuable public content, consider removing the noindex tag. If it must remain noindexed, ensure key information is available on indexed pages.',
                'impact_score' => 35,
            ];
        }

        return $issues;
    }

    // ══════════════════════════════════════════
    //  SCORING
    // ══════════════════════════════════════════

    /**
     * Calculate overall, content, and technical scores based on detected issues.
     */
    protected function calculateScores(array $issues, array $data): array
    {
        // Start at 100 and deduct based on issue severity/impact
        $seoScore = 100;
        $contentScore = 100;
        $technicalScore = 100;

        $contentCategories = ['title', 'meta_description', 'headings', 'content', 'images', 'social', 'duplicate_content', 'ai_readiness'];
        $technicalCategories = ['technical', 'mobile', 'performance', 'links', 'schema', 'redirects'];

        foreach ($issues as $issue) {
            $deduction = $this->getDeduction($issue['severity'], $issue['impact_score']);

            $seoScore -= $deduction;

            if (in_array($issue['category'], $contentCategories)) {
                $contentScore -= $deduction * 1.5; // Weight more for category score
            }
            if (in_array($issue['category'], $technicalCategories)) {
                $technicalScore -= $deduction * 1.5;
            }
        }

        // Bonus points for positive signals
        if (!empty($data['schema_types'] ?? [])) {
            $seoScore += 3;
        }
        if ($data['has_open_graph'] ?? false) {
            $seoScore += 2;
            $contentScore += 2;
        }
        if (($data['word_count'] ?? 0) >= 1000) {
            $contentScore += 5;
        }
        if (($data['is_https'] ?? false)) {
            $technicalScore += 2;
        }

        return [
            'seo_score' => max(0, min(100, round($seoScore, 2))),
            'content_score' => max(0, min(100, round($contentScore, 2))),
            'technical_score' => max(0, min(100, round($technicalScore, 2))),
        ];
    }

    protected function getDeduction(string $severity, float $impactScore): float
    {
        $multiplier = match ($severity) {
            'critical' => 0.15,
            'warning' => 0.08,
            'info' => 0.03,
            default => 0.05,
        };

        return $impactScore * $multiplier;
    }

    /**
     * Get a summary of issues across all pages for a project.
     */
    public function getProjectSummary(int $projectId): array
    {
        $issues = SeoIssue::where('project_id', $projectId)
            ->where('status', 'open')
            ->get();

        return [
            'total_issues' => $issues->count(),
            'critical' => $issues->where('severity', 'critical')->count(),
            'warnings' => $issues->where('severity', 'warning')->count(),
            'info' => $issues->where('severity', 'info')->count(),
            'by_category' => $issues->groupBy('category')->map->count()->sortDesc()->toArray(),
            'top_issues' => $issues->where('severity', 'critical')
                ->sortByDesc('impact_score')
                ->take(10)
                ->values()
                ->toArray(),
            'most_common' => $issues->groupBy('issue_code')
                ->map(fn($group) => [
                    'code' => $group->first()->issue_code,
                    'title' => $group->first()->title,
                    'severity' => $group->first()->severity,
                    'count' => $group->count(),
                ])
                ->sortByDesc('count')
                ->take(10)
                ->values()
                ->toArray(),
        ];
    }
}
