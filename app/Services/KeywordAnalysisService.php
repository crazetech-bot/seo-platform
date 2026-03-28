<?php

namespace App\Services;

use App\Models\Keyword;
use App\Models\Project;
use App\Models\SearchPerformance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KeywordAnalysisService
{
    /**
     * Process raw GSC data into keywords and search_performance records.
     * This is the main data pipeline for Module 1.
     */
    public function processSearchData(Project $project, array $rawRows): array
    {
        $stored = 0;
        $keywordsProcessed = 0;

        DB::beginTransaction();

        try {
            // 1. Store raw search performance data
            foreach (array_chunk($rawRows, 500) as $chunk) {
                $records = [];
                foreach ($chunk as $row) {
                    $records[] = [
                        'project_id' => $project->id,
                        'date' => $row['date'],
                        'query' => $row['query'],
                        'page' => $row['page'] ?? null,
                        'country' => $row['country'] ?? null,
                        'device' => $row['device'] ?? null,
                        'clicks' => $row['clicks'],
                        'impressions' => $row['impressions'],
                        'ctr' => $row['ctr'],
                        'position' => $row['position'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                SearchPerformance::upsert(
                    $records,
                    ['project_id', 'date', 'query', 'page', 'country', 'device'],
                    ['clicks', 'impressions', 'ctr', 'position', 'updated_at']
                );

                $stored += count($records);
            }

            // 2. Aggregate into keywords table
            $keywordsProcessed = $this->aggregateKeywords($project);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'rows_stored' => $stored,
            'keywords_processed' => $keywordsProcessed,
        ];
    }

    /**
     * Aggregate search_performance data into the keywords table.
     * Calculates averages and totals for each unique query.
     */
    public function aggregateKeywords(Project $project): int
    {
        $aggregated = DB::table('search_performance')
            ->select([
                'query',
                DB::raw('MAX(page) as page_url'),
                DB::raw('AVG(position) as avg_position'),
                DB::raw('SUM(clicks) as total_clicks'),
                DB::raw('SUM(impressions) as total_impressions'),
                DB::raw('CASE WHEN SUM(impressions) > 0 THEN CAST(SUM(clicks) AS REAL) / SUM(impressions) ELSE 0 END as avg_ctr'),
            ])
            ->where('project_id', $project->id)
            ->groupBy('query')
            ->get();

        $count = 0;
        foreach ($aggregated as $row) {
            $keyword = Keyword::updateOrCreate(
                [
                    'project_id' => $project->id,
                    'keyword' => $row->query,
                ],
                [
                    'page_url' => $row->page_url,
                    'avg_position' => round($row->avg_position, 2),
                    'total_clicks' => $row->total_clicks,
                    'total_impressions' => $row->total_impressions,
                    'avg_ctr' => round($row->avg_ctr, 4),
                ]
            );

            $keyword->calculatePriorityScore();
            $keyword->save();

            $count++;
        }

        return $count;
    }

    /**
     * Get keyword opportunities — the "quick wins" analysis.
     */
    public function getOpportunities(Project $project, int $limit = 50): Collection
    {
        return Keyword::where('project_id', $project->id)
            ->quickWins()
            ->limit($limit)
            ->get();
    }

    /**
     * Get keyword distribution by position ranges.
     */
    public function getPositionDistribution(Project $project): array
    {
        return [
            'top_3' => Keyword::where('project_id', $project->id)
                ->where('avg_position', '<=', 3)->count(),
            'positions_4_10' => Keyword::where('project_id', $project->id)
                ->whereBetween('avg_position', [4, 10])->count(),
            'positions_11_20' => Keyword::where('project_id', $project->id)
                ->whereBetween('avg_position', [11, 20])->count(),
            'positions_21_50' => Keyword::where('project_id', $project->id)
                ->whereBetween('avg_position', [21, 50])->count(),
            'positions_51_plus' => Keyword::where('project_id', $project->id)
                ->where('avg_position', '>', 50)->count(),
        ];
    }

    /**
     * Get trending keywords — queries gaining impressions over time.
     */
    public function getTrendingKeywords(Project $project, int $days = 28): Collection
    {
        $midPoint = now()->subDays($days / 2)->format('Y-m-d');
        $startDate = now()->subDays($days)->format('Y-m-d');

        // Compare first half vs second half of the period
        $trending = DB::select("
            SELECT * FROM (
                SELECT
                    k.id,
                    k.keyword,
                    k.avg_position,
                    k.total_impressions,
                    COALESCE(recent.impressions, 0) as recent_impressions,
                    COALESCE(older.impressions, 0) as older_impressions,
                    CASE
                        WHEN COALESCE(older.impressions, 0) > 0
                        THEN ((COALESCE(recent.impressions, 0) - COALESCE(older.impressions, 0)) / COALESCE(older.impressions, 1)) * 100
                        ELSE 0
                    END as growth_pct
                FROM keywords k
                LEFT JOIN (
                    SELECT keyword_id, SUM(impressions) as impressions
                    FROM search_performance
                    WHERE project_id = ? AND date >= ?
                    GROUP BY keyword_id
                ) recent ON recent.keyword_id = k.id
                LEFT JOIN (
                    SELECT keyword_id, SUM(impressions) as impressions
                    FROM search_performance
                    WHERE project_id = ? AND date >= ? AND date < ?
                    GROUP BY keyword_id
                ) older ON older.keyword_id = k.id
                WHERE k.project_id = ?
            ) t
            WHERE growth_pct > 20
            ORDER BY growth_pct DESC
            LIMIT 20
        ", [$project->id, $midPoint, $project->id, $startDate, $midPoint, $project->id]);

        return collect($trending);
    }
}
