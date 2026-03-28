<?php

namespace App\Jobs\Report;

use App\Models\ReportSchedule;
use App\Services\Report\ReportDataService;
use App\Services\Report\ReportPdfService;
use App\Services\Report\ReportEmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SendScheduledReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    public function handle(
        ReportDataService $dataService,
        ReportPdfService $pdfService,
        ReportEmailService $emailService,
    ): void {
        $schedules = ReportSchedule::due()->with('report.reportSections')->get();

        Log::info("Processing {$schedules->count()} due report schedules");

        foreach ($schedules as $schedule) {
            try {
                $report = $schedule->report;

                if (!$report) {
                    Log::warning("Schedule #{$schedule->id} has no associated report");
                    continue;
                }

                // Gather fresh data
                $dataService->gatherAllData($report);

                // Generate fresh HTML
                $filePath = $pdfService->generate($report);
                $fileSize = Storage::size($filePath);

                $report->markReady($filePath, $fileSize);

                // Send email
                $emailService->send($report, $schedule);

                Log::info("Scheduled report sent for schedule #{$schedule->id}");
            } catch (\Throwable $e) {
                Log::error("Failed to process schedule #{$schedule->id}: {$e->getMessage()}");
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SendScheduledReportJob failed: {$exception->getMessage()}");
    }
}
