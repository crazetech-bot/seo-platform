<?php

namespace App\Http\Controllers;

use App\Models\LocalSeoProject;
use Illuminate\Http\Request;

class LocalExportController extends Controller
{
    public function keywords(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $keywords = $localSeo->keywords()->get();

        $csv = "Keyword,Location Modifier,Pack Position,Organic Position,Pack Present,Search Volume,Intent,Checked At\n";
        foreach ($keywords as $kw) {
            $csv .= sprintf(
                "\"%s\",\"%s\",%s,%s,\"%s\",%s,\"%s\",\"%s\"\n",
                str_replace('"', '""', $kw->keyword),
                $kw->location_modifier ?? '',
                $kw->local_pack_position ?? 'N/A',
                $kw->organic_position ?? 'N/A',
                $kw->local_pack_present ? 'Yes' : 'No',
                $kw->search_volume ?? '',
                $kw->intent_type,
                $kw->checked_at ?? ''
            );
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"local-keywords-{$localSeo->id}.csv\"",
        ]);
    }

    public function citations(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $citations = $localSeo->citations()->get();

        $csv = "Directory,URL,NAP Status,Business Name,Address,Phone,Website,Last Checked\n";
        foreach ($citations as $cit) {
            $csv .= sprintf(
                "\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\",\"%s\"\n",
                str_replace('"', '""', $cit->directory_name),
                $cit->listing_url ?? '',
                $cit->nap_status,
                str_replace('"', '""', $cit->business_name ?? ''),
                str_replace('"', '""', $cit->address ?? ''),
                $cit->phone ?? '',
                $cit->website ?? '',
                $cit->last_checked_at ?? ''
            );
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"local-citations-{$localSeo->id}.csv\"",
        ]);
    }

    public function report(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        // For now, generate a text-based report
        $project = $localSeo;
        $project->load('gbpProfile', 'keywords', 'citations', 'competitors', 'auditIssues');

        $report = "LOCAL SEO REPORT\n";
        $report .= "================\n\n";
        $report .= "Business: {$project->business_name}\n";
        $report .= "Location: {$project->full_address}\n";
        $report .= "Overall Score: {$project->local_seo_score}/100\n";
        $report .= "Generated: " . now()->toDateTimeString() . "\n\n";

        $report .= "KEYWORDS ({$project->keywords->count()})\n";
        $report .= str_repeat('-', 40) . "\n";
        foreach ($project->keywords as $kw) {
            $report .= "  {$kw->keyword} — Pack: " . ($kw->local_pack_position ?? 'N/A') . " | Organic: " . ($kw->organic_position ?? 'N/A') . "\n";
        }

        $report .= "\nCITATIONS ({$project->citations->count()})\n";
        $report .= str_repeat('-', 40) . "\n";
        foreach ($project->citations as $cit) {
            $report .= "  {$cit->directory_name}: {$cit->nap_status}\n";
        }

        $report .= "\nOPEN ISSUES ({$project->auditIssues->where('status', 'open')->count()})\n";
        $report .= str_repeat('-', 40) . "\n";
        foreach ($project->auditIssues->where('status', 'open') as $issue) {
            $report .= "  [{$issue->severity}] {$issue->title}\n";
        }

        return response($report, 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => "attachment; filename=\"local-seo-report-{$localSeo->id}.txt\"",
        ]);
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
