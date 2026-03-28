<?php

namespace App\Services\Content;

use App\Models\AiKeywordCache;
use App\Models\ContentPage;
use App\Models\ContentReadability;
use App\Models\ContentScore;
use App\Models\ContentSuggestion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReadabilityService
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
     * Analyze readability of a content page.
     */
    public function analyze(ContentPage $page): ?ContentReadability
    {
        $text = strip_tags($page->raw_content ?? '');
        if (strlen($text) < 50) return null;

        $sentences = $this->splitSentences($text);
        $words = str_word_count($text, 1);
        $wordCount = count($words);
        $sentenceCount = max(1, count($sentences));
        $paragraphs = preg_split('/\n\s*\n/', $text);
        $paragraphCount = count(array_filter($paragraphs, fn($p) => strlen(trim($p)) > 0));

        $avgSentenceLength = $wordCount / $sentenceCount;
        $totalSyllables = array_sum(array_map([$this, 'countSyllables'], $words));
        $avgSyllablesPerWord = $totalSyllables / max(1, $wordCount);
        $avgWordLength = array_sum(array_map('strlen', $words)) / max(1, $wordCount);

        // Flesch Reading Ease
        $fleschScore = 206.835 - (1.015 * $avgSentenceLength) - (84.6 * $avgSyllablesPerWord);
        $fleschScore = max(0, min(100, $fleschScore));

        // Flesch-Kincaid Grade Level
        $fkGrade = (0.39 * $avgSentenceLength) + (11.8 * $avgSyllablesPerWord) - 15.59;
        $fkGrade = max(0, $fkGrade);

        // Complex words (3+ syllables)
        $complexWords = count(array_filter($words, fn($w) => $this->countSyllables($w) >= 3));

        // Passive voice detection
        $passiveCount = $this->countPassiveVoice($text);

        $readability = ContentReadability::updateOrCreate(
            ['content_page_id' => $page->id],
            [
                'flesch_score' => round($fleschScore, 2),
                'flesch_kincaid_grade' => round($fkGrade, 2),
                'avg_sentence_length' => round($avgSentenceLength, 2),
                'avg_word_length' => round($avgWordLength, 2),
                'passive_voice_count' => $passiveCount,
                'complex_words_count' => $complexWords,
                'paragraph_count' => $paragraphCount,
                'analyzed_at' => now(),
            ]
        );

        // Store readability score
        ContentScore::updateOrCreate(
            ['content_page_id' => $page->id, 'score_type' => 'readability'],
            [
                'score' => round($fleschScore, 2),
                'issues' => $this->buildIssues($avgSentenceLength, $passiveCount, $sentenceCount, $complexWords, $wordCount, $paragraphs),
                'suggestions' => [],
                'scored_at' => now(),
            ]
        );

        // AI suggestions if available
        if (!empty($this->apiKey)) {
            $this->generateAiSuggestions($page, $text);
        }

        return $readability;
    }

    /**
     * Build readability issues list.
     */
    private function buildIssues(float $avgSentenceLen, int $passiveCount, int $sentenceCount, int $complexWords, int $wordCount, array $paragraphs): array
    {
        $issues = [];

        if ($avgSentenceLen > 20) {
            $issues[] = ['check' => 'sentence_length', 'issue' => 'Average sentence length is ' . round($avgSentenceLen, 1) . ' words (target: under 20)'];
        }

        $passivePercent = $sentenceCount > 0 ? ($passiveCount / $sentenceCount) * 100 : 0;
        if ($passivePercent > 10) {
            $issues[] = ['check' => 'passive_voice', 'issue' => round($passivePercent, 1) . '% passive voice usage (target: under 10%)'];
        }

        if ($wordCount > 0 && ($complexWords / $wordCount) * 100 > 15) {
            $issues[] = ['check' => 'complex_words', 'issue' => 'High percentage of complex words (' . round(($complexWords / $wordCount) * 100, 1) . '%)'];
        }

        foreach ($paragraphs as $p) {
            if (str_word_count($p) > 150) {
                $issues[] = ['check' => 'paragraph_length', 'issue' => 'One or more paragraphs exceed 150 words'];
                break;
            }
        }

        return $issues;
    }

    /**
     * Generate AI readability suggestions.
     */
    private function generateAiSuggestions(ContentPage $page, string $text): void
    {
        $cacheKey = md5("readability_suggestions:{$page->id}:" . md5(substr($text, 0, 500)));
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $excerpt = substr($text, 0, 3000);
            $prompt = <<<PROMPT
You are a content readability expert. Analyze this text and provide improvement suggestions.

Text to analyze:
---
{$excerpt}
---

Return a JSON array of suggestions. Each suggestion should have:
- type: one of "paragraph", "heading", "cta"
- original_text: the problematic sentence or passage (exact quote, max 100 chars)
- suggested_text: improved version
- reason: brief explanation
- impact_score: 1-10 (how much this improves readability)

Focus on:
1. The 3 most complex sentences → suggest simpler versions
2. Jargon → suggest plain language alternatives
3. Weak paragraph openings → suggest stronger hooks
4. Where to add subheadings to break up text

Return 5-8 suggestions. Respond ONLY with valid JSON array.
PROMPT;

            $cached = $this->callClaude($prompt);
            if (empty($cached)) return;
            AiKeywordCache::store($cacheKey, 'readability_suggestions', $cached, 7);
        }

        $suggestions = is_array($cached) && isset($cached[0]) ? $cached : ($cached['suggestions'] ?? []);
        foreach ($suggestions as $s) {
            ContentSuggestion::updateOrCreate(
                [
                    'content_page_id' => $page->id,
                    'suggestion_type' => $s['type'] ?? 'paragraph',
                    'original_text' => $s['original_text'] ?? '',
                ],
                [
                    'suggested_text' => $s['suggested_text'] ?? '',
                    'reason' => $s['reason'] ?? '',
                    'impact_score' => min(10, max(0, $s['impact_score'] ?? 5)),
                    'status' => 'pending',
                ]
            );
        }
    }

    /**
     * Split text into sentences.
     */
    private function splitSentences(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        return array_filter($sentences, fn($s) => str_word_count($s) >= 2);
    }

    /**
     * Count syllables in a word.
     */
    private function countSyllables(string $word): int
    {
        $word = strtolower(trim($word));
        if (strlen($word) <= 2) return 1;

        $word = preg_replace('/(?:[^laeiouy]es|ed|[^laeiouy]e)$/', '', $word);
        $word = preg_replace('/^y/', '', $word);
        preg_match_all('/[aeiouy]{1,2}/', $word, $matches);

        return max(1, count($matches[0]));
    }

    /**
     * Count passive voice constructions.
     */
    private function countPassiveVoice(string $text): int
    {
        $pattern = '/\b(is|are|was|were|been|being|be)\s+([\w]+ed|[\w]+en)\b/i';
        preg_match_all($pattern, $text, $matches);
        return count($matches[0]);
    }

    /**
     * Call Claude API.
     */
    private function callClaude(string $prompt): array
    {
        try {
            $response = Http::timeout(60)->withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 4096,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (!$response->successful()) return [];

            $text = $response->json()['content'][0]['text'] ?? '';
            $text = preg_replace('/```json\s*/', '', $text);
            $text = preg_replace('/```\s*/', '', $text);
            $parsed = json_decode(trim($text), true);
            return is_array($parsed) ? $parsed : [];
        } catch (\Exception $e) {
            Log::error('ReadabilityService Claude error', ['error' => $e->getMessage()]);
            return [];
        }
    }
}
