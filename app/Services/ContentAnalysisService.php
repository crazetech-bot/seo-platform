<?php

namespace App\Services;

use App\Models\Keyword;
use App\Models\PageAudit;

class ContentAnalysisService
{
    /**
     * Calculate Flesch-Kincaid readability score.
     * Returns 0-100 (higher = easier to read).
     */
    public function calculateReadability(string $text): float
    {
        $sentences = $this->countSentences($text);
        $words = str_word_count($text);
        $syllables = $this->countSyllables($text);

        if ($words === 0 || $sentences === 0) {
            return 0;
        }

        // Flesch Reading Ease formula
        $score = 206.835
            - (1.015 * ($words / $sentences))
            - (84.6 * ($syllables / $words));

        return max(0, min(100, round($score, 2)));
    }

    /**
     * Analyze keyword usage on a page relative to target keywords.
     */
    public function analyzeKeywordUsage(PageAudit $pageAudit, array $targetKeywords): array
    {
        $results = [];

        foreach ($targetKeywords as $keyword) {
            $kw = is_string($keyword) ? $keyword : ($keyword->keyword ?? $keyword['keyword'] ?? '');
            if (empty($kw)) continue;

            $kwLower = mb_strtolower($kw);

            $results[$kw] = [
                'keyword' => $kw,
                'in_title' => $this->containsKeyword($pageAudit->title ?? '', $kwLower),
                'in_meta_description' => $this->containsKeyword($pageAudit->meta_description ?? '', $kwLower),
                'in_h1' => $this->keywordInHeadings($pageAudit->h1_tags ?? [], $kwLower),
                'in_h2' => $this->keywordInHeadings($pageAudit->h2_tags ?? [], $kwLower),
                'in_url' => $this->keywordInUrl($pageAudit->url, $kwLower),
                'title_position' => $this->keywordPosition($pageAudit->title ?? '', $kwLower),
                'keyword_density' => 0, // Would need full body text stored
                'optimization_score' => 0,
            ];

            // Calculate optimization score
            $score = 0;
            if ($results[$kw]['in_title']) $score += 30;
            if ($results[$kw]['in_meta_description']) $score += 15;
            if ($results[$kw]['in_h1']) $score += 25;
            if ($results[$kw]['in_h2']) $score += 10;
            if ($results[$kw]['in_url']) $score += 10;
            if ($results[$kw]['title_position'] === 'beginning') $score += 10;

            $results[$kw]['optimization_score'] = min(100, $score);
        }

        return $results;
    }

    /**
     * Generate content recommendations based on audit data.
     */
    public function generateContentRecommendations(PageAudit $pageAudit): array
    {
        $recommendations = [];

        // Word count recommendations
        $wordCount = $pageAudit->word_count ?? 0;
        if ($wordCount < 300) {
            $recommendations[] = [
                'type' => 'content_length',
                'priority' => 'high',
                'message' => "Add more content. Current word count ({$wordCount}) is below the recommended minimum of 300 words.",
                'target' => 'Aim for 800-1500 words for comprehensive coverage.',
            ];
        } elseif ($wordCount < 800) {
            $recommendations[] = [
                'type' => 'content_length',
                'priority' => 'medium',
                'message' => "Consider expanding content from {$wordCount} to 800+ words for better topical coverage.",
                'target' => 'Top-ranking pages average 1000-2000 words for competitive keywords.',
            ];
        }

        // Heading structure
        $h2Count = count($pageAudit->h2_tags ?? []);
        if ($wordCount > 500 && $h2Count < 2) {
            $recommendations[] = [
                'type' => 'content_structure',
                'priority' => 'medium',
                'message' => 'Add more subheadings (H2) to break up long content into scannable sections.',
                'target' => "For {$wordCount} words, aim for " . max(3, intdiv($wordCount, 300)) . " H2 sections.",
            ];
        }

        // Image usage
        if ($wordCount > 300 && ($pageAudit->total_images ?? 0) === 0) {
            $recommendations[] = [
                'type' => 'visual_content',
                'priority' => 'medium',
                'message' => 'Add images, diagrams, or infographics to improve engagement and support visual learners.',
                'target' => 'Include at least 1 image per 300 words of content.',
            ];
        }

        // Readability
        $readability = $pageAudit->readability_score;
        if ($readability !== null && $readability < 50) {
            $recommendations[] = [
                'type' => 'readability',
                'priority' => 'medium',
                'message' => "Readability score ({$readability}) is below average. Simplify complex sentences and use shorter paragraphs.",
                'target' => 'Aim for a Flesch-Kincaid score of 60+ for general audiences.',
            ];
        }

        // Internal linking
        $internalLinks = $pageAudit->internal_links_count ?? 0;
        if ($internalLinks < 3) {
            $recommendations[] = [
                'type' => 'internal_linking',
                'priority' => 'high',
                'message' => "Only {$internalLinks} internal link(s) found. Add more contextual internal links.",
                'target' => 'Include 3-5 internal links to related content using descriptive anchor text.',
            ];
        }

        return $recommendations;
    }

    /**
     * Compare a page against its top-ranking competitors.
     * (Takes competitor data from external analysis or manual input.)
     */
    public function competitorGapAnalysis(PageAudit $pageAudit, array $competitorData): array
    {
        $gaps = [];
        $ourWordCount = $pageAudit->word_count ?? 0;

        // Average competitor metrics
        $avgWords = collect($competitorData)->avg('word_count') ?? 0;
        $avgImages = collect($competitorData)->avg('total_images') ?? 0;
        $avgH2s = collect($competitorData)->avg('h2_count') ?? 0;

        if ($ourWordCount < $avgWords * 0.7) {
            $gaps[] = [
                'metric' => 'Content Length',
                'your_value' => $ourWordCount,
                'competitor_avg' => round($avgWords),
                'gap' => round($avgWords - $ourWordCount),
                'recommendation' => "Your content is " . round(($avgWords - $ourWordCount)) . " words shorter than competitor average.",
            ];
        }

        $ourImages = $pageAudit->total_images ?? 0;
        if ($ourImages < $avgImages * 0.7) {
            $gaps[] = [
                'metric' => 'Visual Content',
                'your_value' => $ourImages,
                'competitor_avg' => round($avgImages),
                'gap' => round($avgImages - $ourImages),
                'recommendation' => "Competitors use " . round($avgImages) . " images on average. Consider adding more.",
            ];
        }

        $ourH2s = count($pageAudit->h2_tags ?? []);
        if ($ourH2s < $avgH2s * 0.7) {
            $gaps[] = [
                'metric' => 'Content Sections',
                'your_value' => $ourH2s,
                'competitor_avg' => round($avgH2s),
                'gap' => round($avgH2s - $ourH2s),
                'recommendation' => "Add more H2 subheadings to match competitor depth of coverage.",
            ];
        }

        return $gaps;
    }

    // ── Private Helpers ──

    protected function countSentences(string $text): int
    {
        return max(1, preg_match_all('/[.!?]+/', $text));
    }

    protected function countSyllables(string $text): int
    {
        $words = str_word_count($text, 1);
        $count = 0;
        foreach ($words as $word) {
            $count += $this->syllablesInWord(strtolower($word));
        }
        return max(1, $count);
    }

    protected function syllablesInWord(string $word): int
    {
        $word = preg_replace('/[^a-z]/', '', $word);
        if (strlen($word) <= 3) {
            return 1;
        }

        // Remove silent e at end
        $word = preg_replace('/e$/', '', $word);

        // Count vowel groups
        preg_match_all('/[aeiouy]+/', $word, $matches);
        $count = count($matches[0]);

        return max(1, $count);
    }

    protected function containsKeyword(string $text, string $keyword): bool
    {
        return str_contains(mb_strtolower($text), $keyword);
    }

    protected function keywordInHeadings(array $headings, string $keyword): bool
    {
        foreach ($headings as $heading) {
            if ($this->containsKeyword($heading, $keyword)) {
                return true;
            }
        }
        return false;
    }

    protected function keywordInUrl(string $url, string $keyword): bool
    {
        $urlPath = parse_url($url, PHP_URL_PATH) ?? '';
        $normalized = str_replace(['-', '_', '/'], ' ', strtolower($urlPath));
        return str_contains($normalized, str_replace(' ', '', $keyword))
            || str_contains($normalized, $keyword);
    }

    protected function keywordPosition(string $text, string $keyword): string
    {
        $pos = mb_strpos(mb_strtolower($text), $keyword);
        if ($pos === false) return 'absent';
        if ($pos < mb_strlen($text) * 0.33) return 'beginning';
        if ($pos < mb_strlen($text) * 0.66) return 'middle';
        return 'end';
    }
}
