<?php

namespace App\Http\Controllers;

use App\Jobs\Cannibalization\DetectCannibalizationJob;
use App\Models\CannibalizationProject;
use Illuminate\Http\Request;

class CannibalizationProjectController extends Controller
{
    public function index()
    {
        $projects = CannibalizationProject::where('user_id', auth()->id())
            ->withCount(['groups', 'groups as critical_count' => fn($q) => $q->where('severity', 'critical')])
            ->latest()
            ->get();

        return view('cannibalization.index', compact('projects'));
    }

    public function create()
    {
        return view('cannibalization.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'gsc_property' => 'nullable|string|max:255',
        ]);

        $project = CannibalizationProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => rtrim($validated['domain'], '/'),
            'gsc_property' => $validated['gsc_property'] ?? null,
            'status' => 'pending',
        ]);

        DetectCannibalizationJob::dispatch($project);

        return redirect()->route('cannibalization.show', $project)
            ->with('success', 'Cannibalization analysis started! This may take a few minutes.');
    }

    public function show(CannibalizationProject $cannibalization)
    {
        $this->authorizeProject($cannibalization);

        $cannibalization->loadCount([
            'groups',
            'groups as critical_count' => fn($q) => $q->where('severity', 'critical'),
            'groups as high_count' => fn($q) => $q->where('severity', 'high'),
            'groups as medium_count' => fn($q) => $q->where('severity', 'medium'),
            'groups as low_count' => fn($q) => $q->where('severity', 'low'),
            'groups as open_count' => fn($q) => $q->where('status', 'open'),
            'groups as resolved_count' => fn($q) => $q->where('status', 'resolved'),
        ]);

        $topGroups = $cannibalization->groups()
            ->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->limit(10)
            ->get();

        return view('cannibalization.show', compact('cannibalization', 'topGroups'));
    }

    public function destroy(CannibalizationProject $cannibalization)
    {
        $this->authorizeProject($cannibalization);
        $cannibalization->delete();

        return redirect()->route('cannibalization.index')
            ->with('success', 'Cannibalization project deleted.');
    }

    private function authorizeProject(CannibalizationProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
