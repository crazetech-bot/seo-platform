<?php

namespace App\Services\Content;

use App\Models\ContentPage;
use App\Models\ContentProject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ContentCrawlerService
{
    /**
     * Crawl a URL and store/update the content page.
     */
    public function crawlUrl(ContentProject $project, string $url): ?ContentPage
    {
        try {
            $response = Http::timeout(30)
                ->withHeaders(['User-Agent' => 'SEOPlatformBot/1.0'])
                ->get($url);

            if (!$response->successful()) {
                Log::warning('ContentCrawler: Failed to fetch URL', ['url' => $url, 'status' => $response->status()]);
                return null;
            }

            $html = $response->body();
            $title = $this->extractTitle($html);
            $metaDescription = $this->extractMetaDescription($html);
            $bodyContent = $this->extractBodyContent($html);
            $wordCount = str_word_count(strip_tags($bodyContent));

            return ContentPage::updateOrCreate(
                ['project_id' => $project->id, 'url' => $url],
                [
                    'title' => $title,
                    'meta_description' => $metaDescription,
                    'raw_content' => $bodyContent,
                    'word_count' => $wordCount,
                    'last_crawled_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            Log::error('ContentCrawler exception', ['url' => $url, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Extract title from HTML.
     */
    private function extractTitle(string $html): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match)) {
            return html_entity_decode(trim($match[1]), ENT_QUOTES, 'UTF-8');
        }
        return null;
    }

    /**
     * Extract meta description from HTML.
     */
    private function extractMetaDescription(string $html): ?string
    {
        if (preg_match('/<meta\s+name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/is', $html, $match)) {
            return html_entity_decode(trim($match[1]), ENT_QUOTES, 'UTF-8');
        }
        if (preg_match('/<meta\s+content=["\']([^"\']*)["\'][^>]*name=["\']description["\'][^>]*>/is', $html, $match)) {
            return html_entity_decode(trim($match[1]), ENT_QUOTES, 'UTF-8');
        }
        return null;
    }

    /**
     * Extract main body content from HTML.
     */
    private function extractBodyContent(string $html): string
    {
        // Remove scripts, styles, nav, footer, header
        $html = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);
        $html = preg_replace('/<nav[^>]*>.*?<\/nav>/is', '', $html);
        $html = preg_replace('/<footer[^>]*>.*?<\/footer>/is', '', $html);
        $html = preg_replace('/<header[^>]*>.*?<\/header>/is', '', $html);

        // Try to get main/article content
        if (preg_match('/<(?:main|article)[^>]*>(.*)<\/(?:main|article)>/is', $html, $match)) {
            return trim($match[1]);
        }

        // Fallback: get body content
        if (preg_match('/<body[^>]*>(.*)<\/body>/is', $html, $match)) {
            return trim($match[1]);
        }

        return $html;
    }
}
