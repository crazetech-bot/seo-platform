<?php

namespace App\Http\Controllers;

use App\Models\CompetitorProject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompetitorExportController extends Controller
{
    /**
     * Export keyword gaps as CSV.
     */
    public function keywords(CompetitorProject $competitor): StreamedResponse
    {
        abort_unless($competitor->user_id === auth()->id(), 403);

        $filename = "keyword-gaps-{$competitor->my_domain}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($competitor) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Keyword', 'Their Position', 'Our Position', 'Volume',
                'Difficulty', 'Opportunity Score', 'Gap Type',
            ]);

            $competitor->keywordGaps()
                ->orderByDesc('opportunity_score')
                ->chunk(200, function ($gaps) use ($handle) {
                    foreach ($gaps as $gap) {
                        fputcsv($handle, [
                            $gap->keyword,
                            $gap->they_rank ?? 'N/A',
                            $gap->we_rank ?? 'Not ranking',
                            $gap->volume ?? '',
                            $gap->difficulty ?? '',
                            $gap->opportunity_score,
                            $gap->getGapType(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Export traffic distribution as CSV.
     */
    public function traffic(CompetitorProject $competitor): StreamedResponse
    {
        abort_unless($competitor->user_id === auth()->id(), 403);

        $filename = "competitor-traffic-{$competitor->my_domain}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($competitor) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Competitor', 'Country Code', 'Country', 'Continent',
                'Traffic Share %', 'Estimated Visits',
            ]);

            foreach ($competitor->competitors()->with('traffic')->get() as $comp) {
                foreach ($comp->traffic->sortByDesc('traffic_share') as $t) {
                    fputcsv($handle, [
                        $comp->domain,
                        $t->country_code,
                        $t->country_name,
                        $t->continent ?? '',
                        round($t->traffic_share * 100, 1),
                        $t->estimated_visits,
                    ]);
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Export full competitive report as CSV (PDF placeholder).
     */
    public function report(CompetitorProject $competitor): StreamedResponse
    {
        abort_unless($competitor->user_id === auth()->id(), 403);

        $filename = "competitive-report-{$competitor->my_domain}-" . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($competitor) {
            $handle = fopen('php://output', 'w');

            // Section: Competitors
            fputcsv($handle, ['=== COMPETITORS ===']);
            fputcsv($handle, ['Domain', 'Label', 'Keywords', 'Avg Position', 'Est. Traffic']);

            foreach ($competitor->competitors()->with(['keywords', 'traffic'])->get() as $comp) {
                fputcsv($handle, [
                    $comp->domain,
                    $comp->getDisplayName(),
                    $comp->keywords->count(),
                    $comp->keywords->avg('position') ? round($comp->keywords->avg('position'), 1) : 'N/A',
                    $comp->traffic->sum('estimated_visits'),
                ]);
            }

            fputcsv($handle, []);

            // Section: Top Keyword Gaps
            fputcsv($handle, ['=== TOP KEYWORD GAPS ===']);
            fputcsv($handle, ['Keyword', 'Their Position', 'Our Position', 'Volume', 'Opportunity Score']);

            $competitor->keywordGaps()
                ->orderByDesc('opportunity_score')
                ->limit(50)
                ->each(function ($gap) use ($handle) {
                    fputcsv($handle, [
                        $gap->keyword,
                        $gap->they_rank ?? 'N/A',
                        $gap->we_rank ?? 'Not ranking',
                        $gap->volume ?? '',
                        $gap->opportunity_score,
                    ]);
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
