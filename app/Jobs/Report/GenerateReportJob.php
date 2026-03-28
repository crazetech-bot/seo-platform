<?php

namespace App\Jobs\Report;

use App\Models\SeoReport;
use App\Services\Report\ReportDataService;
use App\Services\Report\ReportPdfService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 3600;

    public function __construct(
        protected SeoReport $report,
    ) {}

    public function handle(ReportDataService $dataService, ReportPdfService $pdfService): void
    {
        try {
            $this->report->markGenerating();

            Log::info("Generating report #{$this->report->id}: {$this->report->title}");

            // Gather data for all sections
            $dataService->gatherAllData($this->report);

            // Generate HTML file
            $filePath = $pdfService->generate($this->report);
            $fileSize = Storage::size($filePath);

            $this->report->markReady($filePath, $fileSize);

            Log::info("Report #{$this->report->id} generated successfully: {$filePath}");
        } catch (\Throwable $e) {
            Log::error("Report generation failed for #{$this->report->id}: {$e->getMessage()}");
            $this->report->markFailed($e->getMessage());
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("GenerateReportJob failed for report #{$this->report->id}: {$exception->getMessage()}");
        $this->report->markFailed($exception->getMessage());
    }
}
