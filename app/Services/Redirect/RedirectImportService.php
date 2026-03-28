<?php

namespace App\Services\Redirect;

use App\Models\RedirectProject;
use App\Models\RedirectRule;
use Illuminate\Support\Facades\Log;

class RedirectImportService
{
    /**
     * Import redirect rules from a CSV file.
     * Expected columns: source_url, target_url, status_code (optional)
     */
    public function importCsv(RedirectProject $project, string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return ['success' => false, 'imported' => 0, 'errors' => ['Could not open file']];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['success' => false, 'imported' => 0, 'errors' => ['Empty file or invalid CSV']];
        }

        // Normalize headers
        $header = array_map(fn($h) => strtolower(trim($h)), $header);
        $sourceIdx = array_search('source_url', $header);
        $targetIdx = array_search('target_url', $header);
        $statusIdx = array_search('status_code', $header);

        if ($sourceIdx === false || $targetIdx === false) {
            fclose($handle);
            return ['success' => false, 'imported' => 0, 'errors' => ['CSV must have source_url and target_url columns']];
        }

        $imported = 0;
        $errors = [];
        $rowNum = 1;
        $maxRows = 10000;

        while (($row = fgetcsv($handle)) !== false && $imported < $maxRows) {
            $rowNum++;
            $source = trim($row[$sourceIdx] ?? '');
            $target = trim($row[$targetIdx] ?? '');
            $status = $statusIdx !== false ? (int) trim($row[$statusIdx] ?? '301') : 301;

            if (!$source || !$target) {
                $errors[] = "Row {$rowNum}: Missing source or target URL";
                continue;
            }

            if (!in_array($status, [301, 302, 307, 308])) {
                $status = 301;
            }

            RedirectRule::updateOrCreate(
                [
                    'redirect_project_id' => $project->id,
                    'source_url' => $source,
                ],
                [
                    'target_url' => $target,
                    'status_code' => $status,
                    'source' => 'csv_import',
                ]
            );
            $imported++;
        }

        fclose($handle);

        $project->update(['total_rules' => $project->rules()->count()]);

        return ['success' => true, 'imported' => $imported, 'errors' => $errors];
    }

    /**
     * Export all rules as CSV content string.
     */
    public function exportCsv(RedirectProject $project): string
    {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['source_url', 'target_url', 'status_code', 'http_status', 'final_url', 'response_time_ms', 'is_active', 'last_checked_at']);

        $project->rules()->chunk(500, function ($rules) use ($output) {
            foreach ($rules as $rule) {
                fputcsv($output, [
                    $rule->source_url,
                    $rule->target_url,
                    $rule->status_code,
                    $rule->http_status,
                    $rule->final_url,
                    $rule->response_time_ms,
                    $rule->is_active ? 'yes' : 'no',
                    $rule->last_checked_at?->toDateTimeString(),
                ]);
            }
        });

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv;
    }
}
