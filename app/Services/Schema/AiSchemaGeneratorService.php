<?php

namespace App\Services\Schema;

use App\Models\AiKeywordCache;
use App\Models\SchemaProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class AiSchemaGeneratorService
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
     * Generate JSON-LD schema for a page using Claude API.
     *
     * @return array|null The parsed JSON-LD schema array, or null on failure.
     */
    public function generate(SchemaProject $project, string $pageUrl, string $schemaType): ?array
    {
        try {
            // Check cache first
            $cacheKey = "schema_gen_{$project->id}_" . md5($pageUrl) . "_{$schemaType}";
            $cached = AiKeywordCache::getCached($cacheKey);
            if ($cached) {
                return $cached;
            }

            // Fetch page content
            $response = Http::timeout(15)->get($pageUrl);
            if (!$response->successful()) {
                Log::warning('Failed to fetch page for schema generation', [
                    'url' => $pageUrl,
                    'status' => $response->status(),
                ]);
                return null;
            }

            $html = $response->body();
            $crawler = new Crawler($html);

            // Extract page title
            $title = '';
            try {
                $title = $crawler->filter('title')->first()->text('');
            } catch (\Throwable $e) {
                $title = '';
            }

            // Extract body text (first 3000 chars)
            $bodyText = '';
            try {
                $bodyText = $crawler->filter('body')->first()->text('');
                $bodyText = preg_replace('/\s+/', ' ', trim($bodyText));
                $bodyText = mb_substr($bodyText, 0, 3000);
            } catch (\Throwable $e) {
                $bodyText = '';
            }

            // Auto-detect schema type if not specified
            if (empty($schemaType) || $schemaType === 'auto') {
                $schemaType = $this->detectPageType($pageUrl, $title, $bodyText);
            }

            // Build prompt
            $prompt = $this->buildPrompt($schemaType, $pageUrl, $title, $bodyText, $project);

            // Call Claude API
            $apiResponse = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post($this->apiUrl, [
                'model' => $this->model,
                'max_tokens' => 2048,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

            if (!$apiResponse->successful()) {
                Log::error('Claude API request failed for schema generation', [
                    'status' => $apiResponse->status(),
                    'body' => $apiResponse->body(),
                ]);
                return null;
            }

            $responseData = $apiResponse->json();
            $content = $responseData['content'][0]['text'] ?? '';

            // Extract JSON from response
            $parsed = $this->extractJson($content);

            if ($parsed === null) {
                Log::warning('Failed to parse JSON from Claude response', [
                    'url' => $pageUrl,
                    'schema_type' => $schemaType,
                ]);
                return null;
            }

            // Cache result for 24 hours (1 day)
            AiKeywordCache::store($cacheKey, 'schema_generation', $parsed, 1);

            return $parsed;
        } catch (\Throwable $e) {
            Log::error('Schema generation failed', [
                'url' => $pageUrl,
                'schema_type' => $schemaType,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Auto-detect the best schema type based on URL patterns and content.
     */
    public function detectPageType(string $url, string $title, string $bodyText): string
    {
        $urlLower = strtolower($url);
        $titleLower = strtolower($title);
        $contentLower = strtolower($bodyText);

        // Check URL patterns
        if (preg_match('#/(blog|news|post|article)s?(/|$)#', $urlLower)) {
            return 'Article';
        }

        if (preg_match('#/(product|shop|store)s?(/|$)#', $urlLower)) {
            return 'Product';
        }

        if (preg_match('#/(contact|about)(/|$)#', $urlLower)) {
            return 'LocalBusiness';
        }

        // Check content patterns
        if (str_contains($titleLower, 'faq') || str_contains($contentLower, 'frequently asked')) {
            return 'FAQPage';
        }

        if (str_starts_with($titleLower, 'how to') || str_contains($titleLower, 'how to ')) {
            return 'HowTo';
        }

        // Default
        return 'Article';
    }

    /**
     * Build the Claude prompt for schema generation.
     */
    public function buildPrompt(string $schemaType, string $pageUrl, string $title, string $content, SchemaProject $project): string
    {
        $businessInfo = '';
        if ($project->business_name) {
            $businessInfo .= "Business Name: {$project->business_name}\n";
        }
        if ($project->business_address) {
            $businessInfo .= "Business Address: {$project->business_address}\n";
        }
        if ($project->business_phone) {
            $businessInfo .= "Business Phone: {$project->business_phone}\n";
        }
        if ($project->logo_url) {
            $businessInfo .= "Logo URL: {$project->logo_url}\n";
        }
        if ($project->site_name) {
            $businessInfo .= "Site Name: {$project->site_name}\n";
        }

        $prompt = <<<PROMPT
You are an expert in structured data and Schema.org markup. Generate a valid JSON-LD schema of type "{$schemaType}" for the following web page.

Page URL: {$pageUrl}
Page Title: {$title}
Domain: {$project->domain}

PROMPT;

        if (!empty($businessInfo)) {
            $prompt .= <<<PROMPT

Business Information:
{$businessInfo}
PROMPT;
        }

        $prompt .= <<<PROMPT

Page Content (excerpt):
{$content}

Requirements:
- Generate ONLY valid JSON-LD markup, no markdown formatting or code blocks
- Include @context as "https://schema.org"
- Include @type as "{$schemaType}"
- Use real data extracted from the page content
- Fill in all required properties for the schema type
- Follow Google's structured data guidelines for {$schemaType}
- Output raw JSON only, no explanation or surrounding text
PROMPT;

        return $prompt;
    }

    /**
     * Extract JSON from the Claude API response text.
     */
    private function extractJson(string $text): ?array
    {
        // Try direct JSON parse first
        $decoded = json_decode(trim($text), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Try to extract JSON from code blocks
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*?\})\s*```/', $text, $matches)) {
            $decoded = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        // Try to find a JSON object in the text
        if (preg_match('/(\{[\s\S]*\})/', $text, $matches)) {
            $decoded = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
