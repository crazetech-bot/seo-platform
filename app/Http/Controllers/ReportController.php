<?php

namespace App\Http\Controllers;

use App\Jobs\Report\GenerateReportJob;
use App\Models\SeoReport;
use App\Models\ReportSection;
use App\Models\ReportSchedule;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    /**
     * List user's reports.
     */
    public function index()
    {
        $reports = SeoReport::where('user_id', auth()->id())
            ->with('project')
            ->latest()
            ->paginate(20);

        return view('reports.index', compact('reports'));
    }

    /**
     * Show create report form.
     */
    public function create()
    {
        $projects = Project::where('user_id', auth()->id())->get();

        return view('reports.create', compact('projects'));
    }

    /**
     * Store a new report.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'project_id' => 'nullable|exists:projects,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'sections' => 'required|array|min:1',
            'sections.*' => 'string|in:overview,keywords,rankings,backlinks,audit,speed,schema,sitemaps,gsc',
        ]);

        $sectionTitles = [
            'overview' => 'Overview',
            'keywords' => 'Keywords',
            'rankings' => 'Rankings',
            'backlinks' => 'Backlinks',
            'audit' => 'Site Audit',
            'speed' => 'Site Speed',
            'schema' => 'Schema Markup',
            'sitemaps' => 'Sitemaps',
            'gsc' => 'GSC Performance',
        ];

        $report = SeoReport::create([
            'user_id' => auth()->id(),
            'project_id' => $validated['project_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'sections' => $validated['sections'],
            'date_from' => $validated['date_from'],
            'date_to' => $validated['date_to'],
            'status' => 'draft',
        ]);

        foreach ($validated['sections'] as $index => $type) {
            ReportSection::create([
                'seo_report_id' => $report->id,
                'type' => $type,
                'title' => $sectionTitles[$type] ?? ucfirst($type),
                'sort_order' => $index,
            ]);
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Report created successfully.');
    }

    /**
     * Show report details.
     */
    public function show(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $report->load(['reportSections', 'project', 'schedule']);

        return view('reports.show', compact('report'));
    }

    /**
     * Preview report HTML inline.
     */
    public function preview(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $report->load('reportSections');

        $sections = $report->reportSections()->orderBy('sort_order')->get()->map(function ($section) {
            return [
                'type' => $section->type,
                'title' => $section->title,
                'data' => json_decode($section->data_snapshot, true) ?? [],
            ];
        });

        $hasData = $sections->contains(fn($s) => !empty($s['data']) && !isset($s['data']['error']));

        return view('reports.preview', compact('report', 'sections', 'hasData'));
    }

    /**
     * Download the generated report file.
     */
    public function download(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        if (!$report->file_path || !Storage::exists($report->file_path)) {
            return redirect()->route('reports.show', $report)
                ->with('error', 'Report file not found. Please generate the report first.');
        }

        return Storage::download($report->file_path, "seo-report-{$report->id}.html");
    }

    /**
     * Dispatch report generation job.
     */
    public function generate(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        if ($report->status === 'generating') {
            return redirect()->route('reports.show', $report)
                ->with('warning', 'Report is already being generated.');
        }

        GenerateReportJob::dispatch($report);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Report generation started. This may take a moment.');
    }

    /**
     * Show schedule form.
     */
    public function schedule(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $schedule = $report->schedule;

        return view('reports.schedule', compact('report', 'schedule'));
    }

    /**
     * Create or update a report schedule.
     */
    public function storeSchedule(Request $request, SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'frequency' => 'required|in:weekly,biweekly,monthly',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:28',
            'email_recipients' => 'required|string|max:2000',
            'is_active' => 'boolean',
        ]);

        $recipients = array_filter(
            array_map('trim', explode(',', $validated['email_recipients']))
        );

        $schedule = ReportSchedule::updateOrCreate(
            ['seo_report_id' => $report->id],
            [
                'user_id' => auth()->id(),
                'frequency' => $validated['frequency'],
                'day_of_week' => $validated['day_of_week'] ?? null,
                'day_of_month' => $validated['day_of_month'] ?? null,
                'email_recipients' => $recipients,
                'is_active' => $request->boolean('is_active', true),
                'next_send_at' => (new ReportSchedule([
                    'frequency' => $validated['frequency'],
                    'day_of_week' => $validated['day_of_week'] ?? null,
                    'day_of_month' => $validated['day_of_month'] ?? null,
                ]))->calculateNextSendAt(),
            ]
        );

        return redirect()->route('reports.show', $report)
            ->with('success', 'Schedule saved successfully.');
    }

    /**
     * Delete a report.
     */
    public function destroy(SeoReport $report)
    {
        abort_unless($report->user_id === auth()->id(), 403);

        if ($report->file_path && Storage::exists($report->file_path)) {
            Storage::delete($report->file_path);
        }

        $report->delete();

        return redirect()->route('reports.index')
            ->with('success', 'Report deleted successfully.');
    }
}
