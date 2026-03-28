<?php

namespace App\Services\Content;

use App\Models\AiKeywordCache;
use App\Models\ContentPage;
use App\Models\ContentScore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiVisibilityService
{
    private string $apiKey;
    private string $model;
    private string $apiUrl = 'https://api.anthropic.com/v1/messages';

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.api_key') ?? '';
        $this->model = config('services.anthropic.model', 'claude-sonnet-4-20250514');
    }

    /**
     * Score content for AI search discoverability (0-100).
     */
    public function scoreAiVisibility(ContentPage $page): ?ContentScore
    {
        $html = $page->raw_content ?? '';
        $text = strip_tags($html);
        if (strlen($text) < 50) return null;

        $score = 0;
        $issues = [];
        $suggestions = [];

        // Direct Answer Optimization (25 points)
        $score += $this->scoreDirectAnswer($text, $html, $issues, $suggestions);

        // Structured Content (25 points)
        $score += $this->scoreStructuredContent($html, $issues, $suggestions);

        // Schema Markup (20 points)
        $score += $this->scoreSchemaForAi($html, $issues, $suggestions);

        // Entity & Topic Coverage (15 points) — needs AI
        // Content Freshness (15 points)
        $score += $this->scoreContentFreshness($html, $issues, $suggestions);

        // AI deep analysis if available
        if (!empty($this->apiKey)) {
            $aiResult = $this->getAiAnalysis($page, $text);
            if (!empty($aiResult)) {
                // Use AI score for entity coverage (15 points)
                $score += min(15, (int) ($aiResult['entity_coverage_score'] ?? 8));

                if (!empty($aiResult['improvement_suggestions'])) {
                    foreach ($aiResult['improvement_suggestions'] as $s) {
                        $suggestions[] = ['type' => 'ai_visibility', 'suggestion' => $s];
                    }
                }
            }
        } else {
            $score += 8; // Default entity score
        }

        $score = min(100, max(0, $score));

        return ContentScore::updateOrCreate(
            ['content_page_id' => $page->id, 'score_type' => 'ai_visibility'],
            [
                'score' => $score,
                'issues' => $issues,
                'suggestions' => $suggestions,
                'scored_at' => now(),
            ]
        );
    }

    /**
     * Direct Answer Optimization (25 points).
     */
    private function scoreDirectAnswer(string $text, string $html, array &$issues, array &$suggestions): int
    {
        $score = 0;
        $first200Words = implode(' ', array_slice(str_word_count($text, 1), 0, 200));

        // Answers primary query in first ~100 words
        if (strlen($first200Words) > 100) {
            $score += 10;
        } else {
            $issues[] = ['check' => 'direct_answer', 'issue' => 'Content intro is too short for AI discovery'];
        }

        // Contains clear definition pattern
        if (preg_match('/\b(is a|refers to|means|defined as|is the)\b/i', $first200Words)) {
            $score += 8;
        } else {
            $suggestions[] = ['type' => 'ai_visibility', 'suggestion' => 'Include a clear definition in the opening paragraph'];
        }

        // Uses question patterns
        if (preg_match('/\b(what is|how to|why does|when should|where can)\b/i', $html)) {
            $score += 7;
        } else {
            $suggestions[] = ['type' => 'ai_visibility', 'suggestion' => 'Use question-based headings (What is, How to, Why)'];
        }

        return $score;
    }

    /**
     * Structured Content (25 points).
     */
    private function scoreStructuredContent(string $html, array &$issues, array &$suggestions): int
    {
        $score = 0;

        // FAQ section
        if (preg_match('/(faq|frequently\s+asked|common\s+questions)/i', $html)) {
            $score += 10;
        } else {
            $suggestions[] = ['type' => 'faq', 'suggestion' => 'Add an FAQ section to improve AI citability'];
        }

        // Step-by-step lists
        if (preg_match('/<ol[^>]*>.*?<li/is', $html) || preg_match('/step\s+\d/i', $html)) {
            $score += 8;
        }

        // Tables
        if (preg_match('/<table/i', $html)) {
            $score += 7;
        }

        return $score;
    }

    /**
     * Schema Markup for AI (20 points).
     */
    private function scoreSchemaForAi(string $html, array &$issues, array &$suggestions): int
    {
        $score = 0;

        preg_match_all('/<script\s+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $schemas);

        foreach ($schemas[1] as $schemaJson) {
            $schema = json_decode($schemaJson, true);
            if (!$schema) continue;

            $type = $schema['@type'] ?? '';
            if ($type === 'FAQPage') $score += 8;
            elseif ($type === 'HowTo') $score += 7;
            elseif (in_array($type, ['Article', 'BlogPosting', 'NewsArticle'])) $score += 5;

            if (!empty($schema['datePublished'])) $score += 2;
        }

        if ($score === 0) {
            $issues[] = ['check' => 'schema', 'issue' => 'No AI-friendly schema markup found'];
            $suggestions[] = ['type' => 'schema', 'suggestion' => 'Add FAQPage or HowTo schema for AI citation'];
        }

        return min(20, $score);
    }

    /**
     * Content Freshness (15 points).
     */
    private function scoreContentFreshness(string $html, array &$issues, array &$suggestions): int
    {
        $score = 0;

        // Has date
        if (preg_match('/\b(published|updated|modified|date)[:\s].*?\b\d{4}\b/i', $html)) {
            $score += 5;
        }

        // Recent year references
        $currentYear = date('Y');
        $lastYear = $currentYear - 1;
        if (preg_match("/\b({$currentYear}|{$lastYear})\b/", $html)) {
            $score += 5;
        }

        // Statistics references
        if (preg_match('/\b\d+%|\baccording to\b|\bstudy\b|\bresearch\b|\bstatistics\b/i', $html)) {
            $score += 5;
        } else {
            $suggestions[] = ['type' => 'paragraph', 'suggestion' => 'Reference current statistics or studies for freshness'];
        }

        return $score;
    }

    /**
     * Get AI deep analysis.
     */
    private function getAiAnalysis(ContentPage $page, string $text): array
    {
        $cacheKey = md5("ai_visibility:{$page->id}:" . md5(substr($text, 0, 500)));
        $cached = AiKeywordCache::getCached($cacheKey);
        if ($cached) return $cached;

        $excerpt = substr($text, 0, 3000);
        $prompt = <<<PROMPT
You are an AI search optimization expert. Analyze this content for AI search discoverability.

URL: {$page->url}
Title: {$page->title}

Content excerpt:
---
{$excerpt}
---

Return JSON:
{
  "entity_coverage_score": 0-15,
  "is_likely_cited_by_ai": true/false,
  "improvement_suggestions": ["...", "..."],
  "sample_ai_answer_if_optimized": "..."
}

Score entity_coverage_score based on how comprehensively the content covers the topic and mentions related entities/concepts.
Provide 3-5 actionable improvement suggestions.
Respond ONLY with valid JSON.
PROMPT;

        try {
            $response = Http::timeout(60)->withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 2048,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (!$response->successful()) return [];

            $text = $response->json()['content'][0]['text'] ?? '';
            $text = preg_replace('/```json\s*/', '', $text);
            $text = preg_replace('/```\s*/', '', $text);
            $parsed = json_decode(trim($text), true);

            if (is_array($parsed)) {
                AiKeywordCache::store($cacheKey, 'ai_visibility', $parsed, 14);
                return $parsed;
            }
        } catch (\Exception $e) {
            Log::error('AiVisibilityService error', ['error' => $e->getMessage()]);
        }

        return [];
    }
}
