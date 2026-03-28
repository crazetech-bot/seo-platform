<?php

namespace App\Services\Keywords;

use App\Models\Keyword;
use App\Models\Project;
use App\Models\User;
use App\Services\SearchConsoleService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GscKeywordService
{
    public function __construct(
        private SearchConsoleService $gscService,
    ) {}

    /**
     * Pull keyword data from GSC for the last 3 months.
     * Processes in chunks to avoid memory exhaustion.
     */
    public function pullAllKeywords(User $user, Project $project): array
    {
        $startDate = now()->subMonths(3)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        Log::info('GSC keyword pull started', [
            'project' => $project->id,
            'range' => "{$startDate} to {$endDate}",
        ]);

        $updated = 0;
        $totalRows = 0;
        $startRow = 0;
        $rowLimit = 1000;

        do {
            $result = $this->gscService->fetchSearchPerformanceLight(
                $user, $project, $startDate, $endDate, $rowLimit, $startRow
            );

            $rows = $result['rows'];
            $totalRows += count($rows);

            if (!empty($rows)) {
                foreach ($rows as $data) {
                    $keyword = Keyword::updateOrCreate(
                        [
                            'project_id' => $project->id,
                            'keyword' => $data['query'],
                        ],
                        [
                            'avg_position' => $data['position'],
                            'total_clicks' => $data['clicks'],
                            'total_impressions' => $data['impressions'],
                            'avg_ctr' => $data['ctr'],
                            'confidence_level' => 'high',
                        ]
                    );

                    $keyword->calculatePriorityScore();
                    $keyword->save();
                    $updated++;
                }

                unset($rows);
            }

            $startRow += $rowLimit;

            if ($result['has_more']) {
                usleep(200000);
            }
        } while ($result['has_more']);

        Log::info('GSC keyword pull complete', [
            'project' => $project->id,
            'keywords_updated' => $updated,
        ]);

        return [
            'keywords_updated' => $updated,
            'total_rows' => $totalRows,
        ];
    }

    /**
     * Get "striking distance" keywords — position 4-20 with high impressions.
     */
    public function getStrikingDistance(Project $project, int $limit = 50): Collection
    {
        return Keyword::where('project_id', $project->id)
            ->whereBetween('avg_position', [4, 20])
            ->where('total_impressions', '>', 50)
            ->orderByDesc('total_impressions')
            ->limit($limit)
            ->get();
    }

    /**
     * Get keywords with high impressions but low CTR (title/meta fix opportunity).
     */
    public function getLowCtrOpportunities(Project $project, int $limit = 50): Collection
    {
        return Keyword::where('project_id', $project->id)
            ->where('avg_position', '<=', 10)
            ->where('avg_ctr', '<', 0.03)
            ->where('total_impressions', '>', 100)
            ->orderByDesc('total_impressions')
            ->limit($limit)
            ->get();
    }

    /**
     * Get page 2 keywords — quick win targets for content optimization.
     */
    public function getPageTwoKeywords(Project $project, int $limit = 50): Collection
    {
        return Keyword::where('project_id', $project->id)
            ->whereBetween('avg_position', [11, 20])
            ->where('total_impressions', '>', 20)
            ->orderByDesc('total_impressions')
            ->limit($limit)
            ->get();
    }

    /**
     * Get SERP feature opportunities based on existing content signals.
     */
    public function getSerpFeatureOpportunities(Project $project): array
    {
        $keywords = Keyword::where('project_id', $project->id)
            ->where('avg_position', '<=', 10)
            ->orderByDesc('total_impressions')
            ->limit(100)
            ->get();

        $opportunities = [];

        foreach ($keywords as $kw) {
            $features = [];
            $text = strtolower($kw->keyword);

            // Q&A patterns → featured snippet candidate
            if (preg_match('/^(how|what|why|when|where|who|which|can|does|is)\b/', $text)) {
                $features[] = 'featured_snippet';
                $features[] = 'people_also_ask';
            }

            // Comparison patterns → comparison table snippet
            if (preg_match('/\b(vs|versus|compare|comparison|best|top \d+)\b/', $text)) {
                $features[] = 'featured_snippet';
            }

            // List patterns → list snippet
            if (preg_match('/\b(steps|tips|ways|list|guide|examples)\b/', $text)) {
                $features[] = 'featured_snippet';
            }

            if (!empty($features)) {
                $opportunities[] = [
                    'keyword' => $kw,
                    'serp_features' => array_unique($features),
                ];

                // Update the keyword with detected SERP features
                $kw->update(['serp_features' => array_unique($features)]);
            }
        }

        return $opportunities;
    }
}
