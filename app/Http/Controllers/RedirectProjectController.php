<?php

namespace App\Http\Controllers;

use App\Models\RedirectProject;
use Illuminate\Http\Request;

class RedirectProjectController extends Controller
{
    public function index()
    {
        $projects = RedirectProject::where('user_id', auth()->id())
            ->withCount(['rules', 'chains', 'monitors' => fn($q) => $q->where('is_healthy', false)])
            ->latest()
            ->get();

        return view('redirects.index', compact('projects'));
    }

    public function create()
    {
        return view('redirects.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|url|max:255',
        ]);

        $project = RedirectProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => rtrim($validated['domain'], '/'),
            'status' => 'pending',
        ]);

        return redirect()->route('redirects.show', $project)
            ->with('success', 'Redirect project created! Add rules or import a CSV to get started.');
    }

    public function show(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);

        $redirect->loadCount([
            'rules',
            'chains',
            'chains as loops_count' => fn($q) => $q->where('is_loop', true),
            'monitors' => fn($q) => $q->where('is_healthy', false),
        ]);

        $brokenRules = $redirect->rules()
            ->where(function ($q) {
                $q->where('http_status', '>=', 400)->orWhere('http_status', 0);
            })
            ->limit(5)
            ->latest()
            ->get();

        return view('redirects.show', compact('redirect', 'brokenRules'));
    }

    public function destroy(RedirectProject $redirect)
    {
        $this->authorizeProject($redirect);
        $redirect->delete();

        return redirect()->route('redirects.index')
            ->with('success', 'Redirect project deleted.');
    }

    private function authorizeProject(RedirectProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
