<?php

namespace App\Services\Content;

use App\Models\AiKeywordCache;
use App\Models\ContentPage;
use App\Models\ContentSuggestion;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SuggestionService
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
     * Generate all inline suggestions for a page (batched into one AI call).
     */
    public function generateSuggestions(ContentPage $page): array
    {
        if (empty($this->apiKey)) return [];

        $html = $page->raw_content ?? '';
        $text = strip_tags($html);
        if (strlen($text) < 100) return [];

        $cacheKey = md5("suggestions:{$page->id}:" . md5(substr($text, 0, 500)));
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $excerpt = substr($text, 0, 4000);
            $title = $page->title ?? '';
            $meta = $page->meta_description ?? '';
            $url = $page->url;

            // Extract headings
            preg_match_all('/<h([1-6])[^>]*>(.*?)<\/h\1>/is', $html, $headings);
            $headingList = [];
            foreach ($headings[1] as $i => $level) {
                $headingList[] = "H{$level}: " . strip_tags($headings[2][$i]);
            }
            $headingsStr = implode("\n", $headingList);

            $prompt = <<<PROMPT
You are an SEO content optimization expert. Generate actionable inline suggestions for this page.

URL: {$url}
Title: {$title}
Meta Description: {$meta}
Headings:
{$headingsStr}

Content:
---
{$excerpt}
---

Generate suggestions in these categories. Return a JSON array where each item has:
- suggestion_type: one of "title", "meta", "heading", "paragraph", "internal_link", "faq", "schema", "cta"
- original_text: the current text being improved (exact quote, max 150 chars). Empty string if adding new content.
- suggested_text: the improved version or new content to add
- reason: brief explanation of why this change improves SEO
- impact_score: 1-10 (higher = more impactful)

Include:
1. 1-2 title suggestions (keyword optimization, curiosity/benefit variants)
2. 1 meta description suggestion
3. 2-3 heading suggestions (keyword-rich H2s)
4. 2-3 paragraph improvements (clarity, keyword placement)
5. 1-2 internal link suggestions (anchor text opportunities)
6. 2-3 FAQ suggestions (generate questions + answers)
7. 1 schema suggestion (ready-to-paste JSON-LD)

Return 10-15 suggestions total. Respond ONLY with a valid JSON array.
PROMPT;

            $cached = $this->callClaude($prompt);
            if (empty($cached)) return [];
            AiKeywordCache::store($cacheKey, 'content_suggestions', $cached, 7);
        }

        // Store suggestions
        $suggestions = is_array($cached) && isset($cached[0]) ? $cached : [];
        $stored = [];

        foreach ($suggestions as $s) {
            $suggestion = ContentSuggestion::updateOrCreate(
                [
                    'content_page_id' => $page->id,
                    'suggestion_type' => $s['suggestion_type'] ?? 'paragraph',
                    'original_text' => substr($s['original_text'] ?? '', 0, 500),
                ],
                [
                    'suggested_text' => $s['suggested_text'] ?? '',
                    'reason' => $s['reason'] ?? '',
                    'impact_score' => min(10, max(0, $s['impact_score'] ?? 5)),
                    'status' => 'pending',
                ]
            );
            $stored[] = $suggestion;
        }

        return $stored;
    }

    /**
     * Accept a suggestion.
     */
    public function accept(ContentSuggestion $suggestion): void
    {
        $suggestion->update(['status' => 'accepted']);
    }

    /**
     * Reject a suggestion.
     */
    public function reject(ContentSuggestion $suggestion): void
    {
        $suggestion->update(['status' => 'rejected']);
    }

    /**
     * Call Claude API.
     */
    private function callClaude(string $prompt): array
    {
        try {
            $response = Http::timeout(90)->withHeaders([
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
            Log::error('SuggestionService Claude error', ['error' => $e->getMessage()]);
            return [];
        }
    }
}
