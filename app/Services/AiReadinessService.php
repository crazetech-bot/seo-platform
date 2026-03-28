<?php

namespace App\Services;

use App\Models\PageAudit;

class AiReadinessService
{
    /**
     * Calculate AI readiness score (0-100) for a page audit.
     *
     * Signals & weights:
     *  - Schema markup completeness: 25
     *  - Open Graph + Twitter Cards: 15
     *  - Structured headings hierarchy: 15
     *  - Content depth (word count): 15
     *  - FAQ/Q&A patterns: 15
     *  - Meta description quality: 10
     *  - Readability: 5
     */
    public function calculateScore(PageAudit $audit): float
    {
        $breakdown = $this->getBreakdown($audit);

        return round(array_sum(array_column($breakdown, 'score')), 2);
    }

    /**
     * Get detailed breakdown of AI readiness scoring per signal.
     */
    public function getBreakdown(PageAudit $audit): array
    {
        return [
            'schema' => [
                'label' => 'Schema Markup',
                'max' => 25,
                'score' => $this->scoreSchema($audit),
            ],
            'social_meta' => [
                'label' => 'Open Graph & Twitter Cards',
                'max' => 15,
                'score' => $this->scoreSocialMeta($audit),
            ],
            'headings' => [
                'label' => 'Heading Structure',
                'max' => 15,
                'score' => $this->scoreHeadings($audit),
            ],
            'content_depth' => [
                'label' => 'Content Depth',
                'max' => 15,
                'score' => $this->scoreContentDepth($audit),
            ],
            'qa_patterns' => [
                'label' => 'FAQ / Q&A Patterns',
                'max' => 15,
                'score' => $this->scoreQAPatterns($audit),
            ],
            'meta_description' => [
                'label' => 'Meta Description',
                'max' => 10,
                'score' => $this->scoreMetaDescription($audit),
            ],
            'readability' => [
                'label' => 'Readability',
                'max' => 5,
                'score' => $this->scoreReadability($audit),
            ],
        ];
    }

    /**
     * Get rating label from score.
     */
    public function getRating(float $score): string
    {
        if ($score >= 75) return 'good';
        if ($score >= 50) return 'needs-improvement';
        return 'poor';
    }

    // ── Individual Scoring Methods ──

    protected function scoreSchema(PageAudit $audit): float
    {
        $schemas = $audit->schema_types ?? [];
        if (empty($schemas)) return 0;

        $score = 15; // Has schema
        if (count($schemas) >= 2) $score += 10; // Multiple types

        return min(25, $score);
    }

    protected function scoreSocialMeta(PageAudit $audit): float
    {
        $score = 0;
        if ($audit->has_open_graph) $score += 8;
        if ($audit->has_twitter_cards) $score += 7;

        return $score;
    }

    protected function scoreHeadings(PageAudit $audit): float
    {
        $h1s = $audit->h1_tags ?? [];
        $h2s = $audit->h2_tags ?? [];
        $h3s = $audit->h3_tags ?? [];

        if (empty($h1s)) return 0;

        $score = 5; // Has H1
        if (count($h1s) === 1) $score += 3; // Exactly one H1
        if (!empty($h2s)) $score += 4; // Has H2s
        if (!empty($h3s)) $score += 3; // Has H3s (full hierarchy)

        return min(15, $score);
    }

    protected function scoreContentDepth(PageAudit $audit): float
    {
        $wordCount = $audit->word_count ?? 0;

        if ($wordCount >= 1000) return 15;
        if ($wordCount >= 500) return 10;
        if ($wordCount >= 300) return 5;

        return 0;
    }

    protected function scoreQAPatterns(PageAudit $audit): float
    {
        return $this->detectQAPatterns($audit) ? 15 : 0;
    }

    /**
     * Check H2/H3 headings for question-like patterns (FAQ, Q&A).
     */
    public function detectQAPatterns(PageAudit $audit): bool
    {
        $headings = array_merge(
            $audit->h2_tags ?? [],
            $audit->h3_tags ?? []
        );

        $questionWords = ['what', 'how', 'why', 'when', 'where', 'who', 'which', 'can', 'does', 'is', 'are', 'do', 'should', 'will'];
        $questionCount = 0;

        foreach ($headings as $heading) {
            $lower = strtolower(trim($heading));
            // Check if heading starts with a question word or ends with '?'
            foreach ($questionWords as $word) {
                if (str_starts_with($lower, $word . ' ') || str_ends_with($lower, '?')) {
                    $questionCount++;
                    break;
                }
            }
        }

        // At least 2 question-like headings = FAQ pattern
        return $questionCount >= 2;
    }

    protected function scoreMetaDescription(PageAudit $audit): float
    {
        $desc = $audit->meta_description;
        $length = $audit->meta_description_length ?? 0;

        if (empty($desc)) return 0;

        $score = 5; // Has meta description
        if ($length >= 120 && $length <= 160) $score += 5; // Good length

        return $score;
    }

    protected function scoreReadability(PageAudit $audit): float
    {
        $readability = $audit->readability_score;

        if ($readability === null) return 0;
        if ($readability >= 60) return 5;
        if ($readability >= 40) return 3;

        return 0;
    }
}
