<?php

namespace App\Services\Content;

use App\Models\AiKeywordCache;
use App\Models\ContentGap;
use App\Models\ContentPage;
use App\Models\ContentScore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ContentGapService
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
     * Analyze content gaps for a page.
     */
    public function analyzeGaps(ContentPage $page, ?string $primaryKeyword = null): array
    {
        if (empty($this->apiKey)) return [];

        $text = strip_tags($page->raw_content ?? '');
        if (strlen($text) < 100) return [];

        $keyword = $primaryKeyword ?? $this->extractKeyword($page);
        if (!$keyword) return [];

        $cacheKey = md5("content_gaps:{$page->id}:{$keyword}");
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $excerpt = substr($text, 0, 4000);
            $prompt = <<<PROMPT
You are an SEO content gap analyst. Compare this content against what top-ranking pages would cover for the keyword "{$keyword}".

URL: {$page->url}
Title: {$page->title}

Content:
---
{$excerpt}
---

Analyze what's missing compared to comprehensive top-ranking content for "{$keyword}". Return JSON:
{
  "missing_topics": [
    {
      "topic": "...",
      "why_important": "...",
      "suggested_heading": "...",
      "estimated_words_needed": 200
    }
  ],
  "missing_questions": ["...", "..."],
  "missing_data_points": ["...", "..."],
  "format_gaps": ["...", "..."],
  "quick_wins": ["...", "..."],
  "priority_score": 85
}

Identify 3-5 missing topics, 3-5 questions, 2-3 data gaps, 2-3 format gaps, and 3-5 quick wins.
Respond ONLY with valid JSON.
PROMPT;

            $cached = $this->callClaude($prompt);
            if (empty($cached)) return [];
            AiKeywordCache::store($cacheKey, 'content_gaps', $cached, 14);
        }

        // Store gaps in database
        if (!empty($cached['missing_topics'])) {
            foreach ($cached['missing_topics'] as $topic) {
                ContentGap::updateOrCreate(
                    [
                        'project_id' => $page->project_id,
                        'content_page_id' => $page->id,
                        'missing_topic' => $topic['topic'] ?? 'Unknown',
                    ],
                    [
                        'priority_score' => $cached['priority_score'] ?? 50,
                        'status' => 'open',
                    ]
                );
            }
        }

        // Store content gap score
        $gapCount = count($cached['missing_topics'] ?? []);
        $gapScore = max(0, 100 - ($gapCount * 15)); // Fewer gaps = higher score

        ContentScore::updateOrCreate(
            ['content_page_id' => $page->id, 'score_type' => 'content_gap'],
            [
                'score' => $gapScore,
                'issues' => $cached['missing_topics'] ?? [],
                'suggestions' => $cached['quick_wins'] ?? [],
                'scored_at' => now(),
            ]
        );

        return $cached;
    }

    /**
     * Extract keyword from page title.
     */
    private function extractKeyword(ContentPage $page): ?string
    {
        if ($page->title) {
            $title = strtolower(strip_tags($page->title));
            return trim(preg_replace('/\s*[\|\-–—]\s*.+$/', '', $title));
        }
        return null;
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
            Log::error('ContentGapService Claude error', ['error' => $e->getMessage()]);
            return [];
        }
    }
}
