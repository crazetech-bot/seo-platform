<?php

namespace App\Services\Report;

use App\Models\SeoReport;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;

class ReportPdfService
{
    /**
     * Generate an HTML report file that can be downloaded.
     */
    public function generate(SeoReport $report): string
    {
        $report->load('reportSections');

        $sections = $report->reportSections()->orderBy('sort_order')->get()->map(function ($section) {
            return [
                'type' => $section->type,
                'title' => $section->title,
                'data' => json_decode($section->data_snapshot, true) ?? [],
            ];
        });

        $html = View::make('reports.pdf', [
            'report' => $report,
            'sections' => $sections,
        ])->render();

        $directory = "reports/{$report->user_id}";
        Storage::makeDirectory($directory);

        $filename = "{$directory}/report-{$report->id}.html";
        Storage::put($filename, $html);

        return $filename;
    }
}
