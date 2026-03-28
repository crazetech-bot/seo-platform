<?php

namespace App\Services\Competitive;

use App\Models\CompetitorKeywordGap;
use App\Models\CompetitorProject;
use App\Models\Keyword;
use App\Models\Project;
use App\Models\SearchPerformance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OwnDomainBaselineService
{
    /**
     * Pull our own domain's keyword positions from existing GSC data.
     *
     * @return array{keywords: array, total: int}
     */
    public function getBaseline(CompetitorProject $competitorProject): array
    {
        // Find the matching SEO project by domain
        $seoProject = Project::where('domain', $competitorProject->my_domain)
            ->where('user_id', $competitorProject->user_id)
            ->first();

        if (!$seoProject) {
            return ['keywords' => [], 'total' => 0];
        }

        // Get our keyword positions from the keywords table
        $keywords = Keyword::where('project_id', $seoProject->id)
            ->whereNotNull('avg_position')
            ->where('avg_position', '>', 0)
            ->select('keyword', 'avg_position', 'search_volume', 'difficulty_score', 'total_impressions', 'total_clicks', 'intent_type')
            ->get();

        return [
            'keywords' => $keywords->toArray(),
            'total' => $keywords->count(),
        ];
    }

    /**
     * Get our positions as a lookup map: keyword => position.
     */
    public function getPositionMap(CompetitorProject $competitorProject): array
    {
        $seoProject = Project::where('domain', $competitorProject->my_domain)
            ->where('user_id', $competitorProject->user_id)
            ->first();

        if (!$seoProject) {
            return [];
        }

        return Keyword::where('project_id', $seoProject->id)
            ->whereNotNull('avg_position')
            ->pluck('avg_position', 'keyword')
            ->toArray();
    }

    /**
     * Get top performing keywords for our domain.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getTopKeywords(CompetitorProject $competitorProject, int $limit = 50)
    {
        $seoProject = Project::where('domain', $competitorProject->my_domain)
            ->where('user_id', $competitorProject->user_id)
            ->first();

        if (!$seoProject) {
            return collect();
        }

        return Keyword::where('project_id', $seoProject->id)
            ->where('avg_position', '<=', 20)
            ->orderBy('total_impressions', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Update keyword gaps table by comparing our positions with competitor positions.
     */
    public function updateGaps(CompetitorProject $competitorProject): int
    {
        $ourPositions = $this->getPositionMap($competitorProject);
        $gapsUpdated = 0;

        foreach ($competitorProject->competitors as $competitor) {
            $competitorKeywords = $competitor->keywords()
                ->whereNotNull('position')
                ->select('keyword', 'position', 'search_volume', 'keyword_difficulty')
                ->get();

            foreach ($competitorKeywords as $ck) {
                $weRank = $ourPositions[$ck->keyword] ?? null;

                CompetitorKeywordGap::updateOrCreate(
                    [
                        'project_id' => $competitorProject->id,
                        'keyword' => $ck->keyword,
                    ],
                    [
                        'they_rank' => $ck->position,
                        'we_rank' => $weRank ? (int) round($weRank) : null,
                        'volume' => $ck->search_volume,
                        'difficulty' => $ck->keyword_difficulty,
                        'opportunity_score' => $this->calculateOpportunityScore(
                            $ck->search_volume,
                            $ck->keyword_difficulty,
                            $ck->position,
                            $weRank
                        ),
                    ]
                );
                $gapsUpdated++;
            }
        }

        Log::info("Updated {$gapsUpdated} keyword gaps for project {$competitorProject->id}");

        return $gapsUpdated;
    }

    /**
     * Calculate opportunity score for a keyword gap.
     */
    private function calculateOpportunityScore(?int $volume, ?float $difficulty, ?int $theyRank, ?float $weRank): float
    {
        $score = 0;

        // Volume score (0-30)
        $vol = $volume ?? 0;
        $score += min(30, ($vol / 1000) * 10);

        // Difficulty score (0-20, lower difficulty = higher score)
        $diff = $difficulty ?? 50;
        $score += max(0, 20 - ($diff / 5));

        // Position gap score (0-25)
        if ($weRank === null || $weRank === 0) {
            $score += 15; // Not ranking = opportunity
        } elseif ($theyRank && $theyRank < $weRank) {
            $gap = $weRank - $theyRank;
            $score += min(25, $gap * 1.5);
        }

        // Competitor position bonus (0-25, they rank well = keyword is valuable)
        if ($theyRank && $theyRank <= 10) {
            $score += 25 - ($theyRank * 2);
        }

        return min(100, max(0, round($score, 2)));
    }
}
