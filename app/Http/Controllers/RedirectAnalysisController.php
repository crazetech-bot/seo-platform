<?php

namespace App\Http\Controllers;

use App\Jobs\Redirect\MonitorRedirectsJob;
use App\Models\RedirectProject;
use App\Models\RedirectRule;
use App\Services\Redirect\RedirectImportService;
use Illuminate\Http\Request;

class RedirectAnalysisController extends Controller
{
    public function rules(RedirectProject $redirect, Request $request)
    {
        $this->authorizeProject($redirect);

        $query = $redirect->rules();

        if ($request->filled('status')) {
            match ($request->status) {
                'active' => $query->active(),
                'broken' => $query->broken(),
                'redirected' => $query->redirected(),
                default => null,
            };
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        $rules = $query->latest()->paginate(50)->appends($request->query());

        $totalCount = $redirect->rules()->count();
        $activeCount = $redirect->rules()->active()->count();
        $brokenCount = $redirect->rules()->broken()->count();
        $redirectedCount = $redirect->rules()->redirected()->count();

        return view('redirects.rules', compact(
            'redirect', 'rules', 'totalCount', 'activeCount', 'brokenCount', 'redirectedCount'
        ));
    }

    public function storeRule(Request $request, RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        $validated = $request->validate([
            'source_url' => 'required|string|max:2048',
            'target_url' => 'required|string|max:2048',
            'status_code' => 'required|integer|in:301,302,307,308',
        ]);

        $redirect->rules()->create([
            'source_url' => $validated['source_url'],
            'target_url' => $validated['target_url'],
            'status_code' => $validated['status_code'],
            'source' => 'manual',
        ]);

        $redirect->update(['total_rules' => $redirect->rules()->count()]);

        return redirect()->back()->with('success', 'Redirect rule added.');
    }

    public function destroyRule(RedirectProject $redirect, RedirectRule $rule)
    {
        $this->authorizeProject($redirect);
        abort_unless($rule->redirect_project_id === $redirect->id, 403);

        $rule->delete();
        $redirect->update(['total_rules' => $redirect->rules()->count()]);

        return redirect()->back()->with('success', 'Redirect rule deleted.');
    }

    public function chains(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        $chains = $redirect->chains()->latest()->get();
        $loopCount = $chains->where('is_loop', true)->count();

        return view('redirects.chains', compact('redirect', 'chains', 'loopCount'));
    }

    public function monitors(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        $monitors = $redirect->monitors()->latest()->get();

        return view('redirects.monitors', compact('redirect', 'monitors'));
    }

    public function storeMonitor(Request $request, RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        $validated = $request->validate([
            'url' => 'required|url|max:2048',
            'expected_status' => 'required|integer|in:301,302,307,308',
            'expected_target' => 'required|string|max:2048',
        ]);

        $redirect->monitors()->create($validated);

        return redirect()->back()->with('success', 'Monitor added.');
    }

    public function import(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        return view('redirects.import', compact('redirect'));
    }

    public function importRun(Request $request, RedirectProject $redirect, RedirectImportService $importer)
    {
        $this->authorizeProject($redirect);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $result = $importer->importCsv($redirect, $path);

        if ($result['success']) {
            $message = "Imported {$result['imported']} redirect rules.";
            if (!empty($result['errors'])) {
                $message .= ' ' . count($result['errors']) . ' rows had errors.';
            }
            return redirect()->back()->with('success', $message);
        }

        return redirect()->back()->with('error', implode(', ', $result['errors']));
    }

    public function export(RedirectProject $redirect, RedirectImportService $exporter)
    {
        $this->authorizeProject($redirect);

        $csv = $exporter->exportCsv($redirect);
        $filename = 'redirects-' . $redirect->id . '-' . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function refresh(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        MonitorRedirectsJob::dispatch($redirect);

        return redirect()->back()
            ->with('success', 'Redirect analysis started! This may take a few minutes.');
    }

    private function authorizeProject(RedirectProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
