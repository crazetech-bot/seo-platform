<?php

namespace App\Services\Report;

use App\Models\SeoReport;
use App\Models\ReportSchedule;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ReportEmailService
{
    public function send(SeoReport $report, ReportSchedule $schedule): void
    {
        if (!$report->file_path || !Storage::exists($report->file_path)) {
            Log::warning("Report file not found for report {$report->id}");
            return;
        }

        $recipients = $schedule->email_recipients ?? [];
        if (empty($recipients)) return;

        foreach ($recipients as $email) {
            try {
                Mail::raw(
                    "Your SEO report '{$report->title}' is ready. Please find the report attached.",
                    function ($message) use ($email, $report) {
                        $message->to($email)
                            ->subject("SEO Report: {$report->title}")
                            ->attach(Storage::path($report->file_path), [
                                'as' => 'seo-report.html',
                                'mime' => 'text/html',
                            ]);
                    }
                );
            } catch (\Throwable $e) {
                Log::error("Failed to send report email to {$email}: {$e->getMessage()}");
            }
        }

        $schedule->update([
            'last_sent_at' => now(),
            'next_send_at' => $schedule->calculateNextSendAt(),
        ]);
    }
}
