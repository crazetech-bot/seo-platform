<?php

namespace App\Services\InternalLinks;

use App\Models\InternalLink;
use App\Models\InternalLinkPage;
use App\Models\InternalLinkProject;
use Illuminate\Support\Facades\Log;

class AuthorityScoreService
{
    protected const DAMPING_FACTOR = 0.85;
    protected const ITERATIONS = 20;

    /**
     * Calculate PageRank-style authority scores for all pages.
     */
    public function calculate(InternalLinkProject $project): void
    {
        $pages = InternalLinkPage::where('project_id', $project->id)->get();

        if ($pages->isEmpty()) {
            return;
        }

        // Build adjacency: outbound links per page
        $links = InternalLink::where('project_id', $project->id)->get();

        $outboundMap = [];  // url => [target_urls]
        $outboundCount = []; // url => count of unique outbound
        $inboundMap = [];   // url => [source_urls]

        foreach ($links as $link) {
            $outboundMap[$link->source_url][] = $link->target_url;
            $inboundMap[$link->target_url][] = $link->source_url;
        }

        // Unique outbound counts
        foreach ($outboundMap as $url => $targets) {
            $outboundCount[$url] = count(array_unique($targets));
        }

        // Initialize scores
        $scores = [];
        foreach ($pages as $page) {
            $scores[$page->url] = 1.0;
        }

        $totalPages = count($scores);
        $baseScore = (1 - self::DAMPING_FACTOR) / $totalPages;

        // Iterate
        for ($i = 0; $i < self::ITERATIONS; $i++) {
            $newScores = [];

            foreach ($pages as $page) {
                $incomingScore = 0;

                foreach (array_unique($inboundMap[$page->url] ?? []) as $sourceUrl) {
                    $sourceOut = $outboundCount[$sourceUrl] ?? 1;
                    $sourceScore = $scores[$sourceUrl] ?? 0;
                    $incomingScore += $sourceScore / max($sourceOut, 1);
                }

                $newScores[$page->url] = $baseScore + (self::DAMPING_FACTOR * $incomingScore);
            }

            $scores = $newScores;
        }

        // Normalize to 0-100
        $maxScore = max($scores) ?: 1;
        $minScore = min($scores);
        $range = $maxScore - $minScore ?: 1;

        foreach ($pages as $page) {
            $rawScore = $scores[$page->url] ?? 0;
            $normalized = round((($rawScore - $minScore) / $range) * 100, 1);

            $page->update(['page_authority_score' => $normalized]);
        }

        Log::info("Authority scores calculated for {$totalPages} pages in project {$project->id}");
    }
}
