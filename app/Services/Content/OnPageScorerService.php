<?php

namespace App\Services\Content;

use App\Models\ContentPage;
use App\Models\ContentScore;
use Masterminds\HTML5;

class OnPageScorerService
{
    /**
     * Score a page across all SEO checks (0-100).
     */
    public function scorePage(ContentPage $page, ?string $primaryKeyword = null): ContentScore
    {
        $html = $page->raw_content ?? '';
        $issues = [];
        $suggestions = [];
        $score = 0;

        if (empty($html)) {
            return $this->storeScore($page, 0, [['check' => 'content', 'issue' => 'No content available']], []);
        }

        $doc = $this->parseHtml($html);
        $textContent = strip_tags($html);
        $wordCount = str_word_count($textContent);
        $keyword = $primaryKeyword ?? $this->extractPrimaryKeyword($page);

        // Title Tag (15 points)
        $score += $this->scoreTitle($page, $keyword, $issues, $suggestions);

        // Meta Description (10 points)
        $score += $this->scoreMetaDescription($page, $keyword, $issues, $suggestions);

        // Heading Structure (15 points)
        $score += $this->scoreHeadings($html, $keyword, $issues, $suggestions);

        // Content Quality (20 points)
        $score += $this->scoreContentQuality($textContent, $keyword, $wordCount, $issues, $suggestions);

        // Internal Linking (10 points)
        $score += $this->scoreInternalLinks($html, $page, $issues, $suggestions);

        // Images (10 points)
        $score += $this->scoreImages($html, $keyword, $issues, $suggestions);

        // Schema Markup (10 points)
        $score += $this->scoreSchema($html, $issues, $suggestions);

        // URL Structure (5 points)
        $score += $this->scoreUrl($page->url, $keyword, $issues, $suggestions);

        // Page Experience (5 points)
        $score += $this->scorePageExperience($page->url, $issues, $suggestions);

        return $this->storeScore($page, min(100, max(0, $score)), $issues, $suggestions);
    }

    /**
     * Title Tag scoring (15 points).
     */
    private function scoreTitle(ContentPage $page, ?string $keyword, array &$issues, array &$suggestions): int
    {
        $title = $page->title ?? '';
        $score = 0;

        if (!empty($title)) {
            $score += 5;

            if ($keyword && stripos($title, $keyword) !== false) {
                $score += 5;
            } else {
                $issues[] = ['check' => 'title', 'issue' => 'Title does not contain primary keyword'];
                $suggestions[] = ['type' => 'title', 'suggestion' => "Include \"{$keyword}\" in the title tag"];
            }

            $len = strlen($title);
            if ($len >= 50 && $len <= 60) {
                $score += 3;
            } else {
                $issues[] = ['check' => 'title', 'issue' => "Title length is {$len} chars (ideal: 50-60)"];
            }

            $score += 2; // Duplicate check placeholder
        } else {
            $issues[] = ['check' => 'title', 'issue' => 'Missing title tag'];
            $suggestions[] = ['type' => 'title', 'suggestion' => 'Add a descriptive title tag with your primary keyword'];
        }

        return $score;
    }

    /**
     * Meta Description scoring (10 points).
     */
    private function scoreMetaDescription(ContentPage $page, ?string $keyword, array &$issues, array &$suggestions): int
    {
        $meta = $page->meta_description ?? '';
        $score = 0;

        if (!empty($meta)) {
            $score += 4;

            if ($keyword && stripos($meta, $keyword) !== false) {
                $score += 3;
            } else {
                $issues[] = ['check' => 'meta', 'issue' => 'Meta description does not contain primary keyword'];
            }

            $len = strlen($meta);
            if ($len >= 140 && $len <= 160) {
                $score += 2;
            } else {
                $issues[] = ['check' => 'meta', 'issue' => "Meta description length is {$len} chars (ideal: 140-160)"];
            }

            if (preg_match('/\b(learn|discover|get|find|try|start|buy|read)\b/i', $meta)) {
                $score += 1;
            } else {
                $suggestions[] = ['type' => 'meta', 'suggestion' => 'Add a call-to-action word to your meta description'];
            }
        } else {
            $issues[] = ['check' => 'meta', 'issue' => 'Missing meta description'];
            $suggestions[] = ['type' => 'meta', 'suggestion' => 'Add a meta description of 140-160 characters with your primary keyword'];
        }

        return $score;
    }

    /**
     * Heading Structure scoring (15 points).
     */
    private function scoreHeadings(string $html, ?string $keyword, array &$issues, array &$suggestions): int
    {
        $score = 0;

        preg_match_all('/<h1[^>]*>(.*?)<\/h1>/is', $html, $h1s);
        $h1Count = count($h1s[1]);

        if ($h1Count === 1) {
            $score += 5;
            $h1Text = strip_tags($h1s[1][0]);
            if ($keyword && stripos($h1Text, $keyword) !== false) {
                $score += 4;
            } else {
                $issues[] = ['check' => 'heading', 'issue' => 'H1 does not contain primary keyword'];
            }
        } elseif ($h1Count === 0) {
            $issues[] = ['check' => 'heading', 'issue' => 'Missing H1 tag'];
        } else {
            $issues[] = ['check' => 'heading', 'issue' => "Multiple H1 tags found ({$h1Count})"];
            $score += 2;
        }

        preg_match_all('/<h([2-3])[^>]*>(.*?)<\/h\1>/is', $html, $subHeadings);
        if (count($subHeadings[0]) >= 2) {
            $score += 3;
        } else {
            $issues[] = ['check' => 'heading', 'issue' => 'Not enough subheadings (H2/H3)'];
            $suggestions[] = ['type' => 'heading', 'suggestion' => 'Add more H2/H3 subheadings to organize content'];
        }

        if ($keyword && count($subHeadings[2]) > 0) {
            $kwInSubs = 0;
            foreach ($subHeadings[2] as $sub) {
                if (stripos(strip_tags($sub), $keyword) !== false) $kwInSubs++;
            }
            if ($kwInSubs > 0) $score += 3;
        }

        return $score;
    }

    /**
     * Content Quality scoring (20 points).
     */
    private function scoreContentQuality(string $text, ?string $keyword, int $wordCount, array &$issues, array &$suggestions): int
    {
        $score = 0;

        // Word count target (300+ for most pages)
        if ($wordCount >= 300) {
            $score += 5;
        } else {
            $issues[] = ['check' => 'content', 'issue' => "Low word count: {$wordCount} (minimum 300 recommended)"];
        }

        if ($keyword && $wordCount > 0) {
            $kwCount = substr_count(strtolower($text), strtolower($keyword));
            $density = ($kwCount / $wordCount) * 100;

            if ($density >= 0.5 && $density <= 2.0) {
                $score += 5;
            } elseif ($density > 4.0) {
                $score -= 10;
                $issues[] = ['check' => 'content', 'issue' => "Keyword stuffing detected: {$keyword} density is " . round($density, 1) . '%'];
            } else {
                $issues[] = ['check' => 'content', 'issue' => "Keyword density for \"{$keyword}\" is " . round($density, 1) . '% (ideal: 0.5-2%)'];
            }

            // Secondary/semantic keywords present
            $score += 4; // Placeholder — AI analysis fills this
        }

        $score += 3; // LSI placeholder

        return max(0, $score);
    }

    /**
     * Internal Links scoring (10 points).
     */
    private function scoreInternalLinks(string $html, ContentPage $page, array &$issues, array &$suggestions): int
    {
        $score = 0;
        $domain = parse_url($page->url, PHP_URL_HOST) ?? '';

        preg_match_all('/<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $html, $links);
        $internalLinks = 0;
        $descriptiveAnchors = 0;

        foreach ($links[1] as $i => $href) {
            $linkHost = parse_url($href, PHP_URL_HOST);
            if (empty($linkHost) || $linkHost === $domain) {
                $internalLinks++;
                $anchor = strip_tags($links[2][$i]);
                if (strlen($anchor) > 3 && !preg_match('/^(click here|here|read more|link)$/i', $anchor)) {
                    $descriptiveAnchors++;
                }
            }
        }

        if ($internalLinks >= 2) {
            $score += 5;
        } else {
            $issues[] = ['check' => 'links', 'issue' => "Only {$internalLinks} internal link(s) found (minimum 2)"];
            $suggestions[] = ['type' => 'internal_link', 'suggestion' => 'Add more internal links to related content'];
        }

        if ($descriptiveAnchors > 0) $score += 3;
        if ($internalLinks >= 2) $score += 2;

        return $score;
    }

    /**
     * Images scoring (10 points).
     */
    private function scoreImages(string $html, ?string $keyword, array &$issues, array &$suggestions): int
    {
        $score = 0;

        preg_match_all('/<img\s[^>]*>/is', $html, $images);
        $imgCount = count($images[0]);

        if ($imgCount >= 1) {
            $score += 3;

            $missingAlt = 0;
            $kwInAlt = 0;
            foreach ($images[0] as $img) {
                if (!preg_match('/alt=["\']([^"\']*)["\']/', $img, $altMatch) || empty(trim($altMatch[1]))) {
                    $missingAlt++;
                } elseif ($keyword && stripos($altMatch[1], $keyword) !== false) {
                    $kwInAlt++;
                }
            }

            if ($missingAlt === 0) {
                $score += 4;
            } else {
                $issues[] = ['check' => 'images', 'issue' => "{$missingAlt} image(s) missing alt text"];
            }

            if ($kwInAlt > 0) $score += 3;
        } else {
            $issues[] = ['check' => 'images', 'issue' => 'No images found on page'];
            $suggestions[] = ['type' => 'paragraph', 'suggestion' => 'Add at least one relevant image with descriptive alt text'];
        }

        return $score;
    }

    /**
     * Schema Markup scoring (10 points).
     */
    private function scoreSchema(string $html, array &$issues, array &$suggestions): int
    {
        $score = 0;

        if (preg_match('/<script\s+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $schemaMatch)) {
            $score += 5;
            $schema = json_decode($schemaMatch[1], true);
            if ($schema && isset($schema['@type'])) {
                $score += 3;
                if (!empty($schema['name']) || !empty($schema['headline'])) $score += 2;
            }
        } else {
            $issues[] = ['check' => 'schema', 'issue' => 'No JSON-LD schema markup found'];
            $suggestions[] = ['type' => 'schema', 'suggestion' => 'Add structured data (JSON-LD) matching your content type'];
        }

        return $score;
    }

    /**
     * URL Structure scoring (5 points).
     */
    private function scoreUrl(string $url, ?string $keyword, array &$issues, array &$suggestions): int
    {
        $score = 0;
        $path = parse_url($url, PHP_URL_PATH) ?? '';

        if ($keyword) {
            $kwSlug = str_replace(' ', '-', strtolower($keyword));
            if (stripos($path, $kwSlug) !== false || stripos($path, str_replace('-', '', $kwSlug)) !== false) {
                $score += 3;
            } else {
                $issues[] = ['check' => 'url', 'issue' => 'URL does not contain primary keyword'];
            }
        }

        if (strlen($path) < 80 && substr_count($path, '/') <= 4) {
            $score += 2;
        } else {
            $issues[] = ['check' => 'url', 'issue' => 'URL is too long or deeply nested'];
        }

        return $score;
    }

    /**
     * Page Experience scoring (5 points).
     */
    private function scorePageExperience(string $url, array &$issues, array &$suggestions): int
    {
        $score = 0;

        if (str_starts_with($url, 'https://')) {
            $score += 2;
        } else {
            $issues[] = ['check' => 'experience', 'issue' => 'Page is not served over HTTPS'];
        }

        // Mobile + speed checks would use PageSpeed API data if available
        $score += 3; // Default pass for now

        return $score;
    }

    /**
     * Extract primary keyword from page title/URL.
     */
    private function extractPrimaryKeyword(ContentPage $page): ?string
    {
        if ($page->title) {
            $title = strtolower(strip_tags($page->title));
            $title = preg_replace('/\s*[\|\-–—]\s*.+$/', '', $title);
            return trim($title);
        }
        return null;
    }

    /**
     * Parse HTML string to DOM.
     */
    private function parseHtml(string $html): ?\DOMDocument
    {
        try {
            $parser = new HTML5();
            return $parser->loadHTML($html);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Store score in database.
     */
    private function storeScore(ContentPage $page, float $score, array $issues, array $suggestions): ContentScore
    {
        return ContentScore::updateOrCreate(
            ['content_page_id' => $page->id, 'score_type' => 'seo'],
            [
                'score' => $score,
                'issues' => $issues,
                'suggestions' => $suggestions,
                'scored_at' => now(),
            ]
        );
    }
}
