<?php

namespace App\Services\Content;

use App\Models\AiKeywordCache;
use App\Models\ContentBrief;
use App\Models\ContentBriefSection;
use App\Models\ContentProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BriefGeneratorService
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
     * Check if AI is configured.
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * Generate a full content brief for a keyword.
     */
    public function generateBrief(ContentProject $project, array $input): ?ContentBrief
    {
        $keyword = $input['keyword'];
        $contentType = $input['content_type'] ?? 'blog';
        $audience = $input['target_audience'] ?? $project->target_audience ?? 'general audience';
        $brandVoice = $input['brand_voice'] ?? $project->brand_voice ?? 'professional';
        $competitorUrls = $input['competitor_urls'] ?? [];

        $cacheKey = md5("brief:{$project->id}:{$keyword}:{$contentType}");
        $cached = AiKeywordCache::getCached($cacheKey);

        if (!$cached) {
            $competitorContext = '';
            if (!empty($competitorUrls)) {
                $competitorContext = "Competitor URLs to analyze and outperform:\n" . implode("\n", $competitorUrls);
            }

            $prompt = <<<PROMPT
You are an expert SEO content strategist. Generate a comprehensive content brief.

Target keyword: "{$keyword}"
Content type: {$contentType}
Target audience: {$audience}
Brand voice: {$brandVoice}
Domain: {$project->domain}
{$competitorContext}

Return a JSON object with this exact structure:
{
  "title_options": [
    { "title": "...", "why": "..." }
  ],
  "meta_description": "...",
  "target_word_count": 1800,
  "primary_keyword": "{$keyword}",
  "secondary_keywords": ["...", "..."],
  "lsi_keywords": ["...", "..."],
  "search_intent": "informational|commercial|transactional",
  "content_angle": "...",
  "unique_value_proposition": "...",
  "outline": [
    {
      "section_type": "intro",
      "heading": "...",
      "talking_points": ["...", "..."],
      "word_count_target": 150,
      "keywords_to_include": ["..."]
    }
  ],
  "faq_section": [
    { "question": "...", "answer_guide": "..." }
  ],
  "internal_links_to_include": ["...", "..."],
  "schema_type": "Article|FAQPage|HowTo",
  "serp_features_to_target": ["featured_snippet", "paa"],
  "competitor_gaps_to_fill": ["...", "..."],
  "ai_answer_optimization_tips": ["...", "..."],
  "estimated_traffic_potential": 500,
  "content_freshness": "evergreen|trending|seasonal"
}

Generate 3 title options. Include 5-8 secondary keywords, 5-8 LSI keywords.
The outline should have 5-8 sections covering the topic comprehensively.
Include 5-7 FAQs based on common search queries.
Respond ONLY with valid JSON, no markdown.
PROMPT;

            $cached = $this->callClaude($prompt);
            if (empty($cached)) {
                return null;
            }
            AiKeywordCache::store($cacheKey, 'content_brief', $cached, 30);
        }

        // Store brief
        $brief = ContentBrief::create([
            'project_id' => $project->id,
            'keyword' => $keyword,
            'target_url' => $input['target_url'] ?? null,
            'content_type' => $contentType,
            'target_word_count' => $cached['target_word_count'] ?? 1500,
            'brief_data' => $cached,
            'status' => 'draft',
        ]);

        // Store outline sections
        if (!empty($cached['outline'])) {
            foreach ($cached['outline'] as $i => $section) {
                ContentBriefSection::create([
                    'brief_id' => $brief->id,
                    'section_type' => $section['section_type'] ?? 'body',
                    'heading' => $section['heading'] ?? 'Section ' . ($i + 1),
                    'talking_points' => $section['talking_points'] ?? [],
                    'word_count_target' => $section['word_count_target'] ?? 200,
                    'keywords_to_include' => $section['keywords_to_include'] ?? [],
                    'sort_order' => $i,
                ]);
            }
        }

        return $brief;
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
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

            if (!$response->successful()) {
                Log::warning('BriefGenerator Claude API error', ['status' => $response->status()]);
                return [];
            }

            $body = $response->json();
            $text = $body['content'][0]['text'] ?? '';

            return $this->parseJsonResponse($text);
        } catch (\Exception $e) {
            Log::error('BriefGenerator Claude API exception', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Parse JSON from Claude response, stripping markdown fences.
     */
    private function parseJsonResponse(string $text): array
    {
        $text = preg_replace('/```json\s*/', '', $text);
        $text = preg_replace('/```\s*/', '', $text);
        $text = trim($text);

        $parsed = json_decode($text, true);
        return is_array($parsed) ? $parsed : [];
    }
}
