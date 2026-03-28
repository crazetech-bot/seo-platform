<?php

namespace App\Http\Controllers;

use App\Models\ContentProject;
use App\Services\Content\ContentCrawlerService;
use App\Jobs\Content\AnalyzeContentPageJob;
use Illuminate\Http\Request;

class ContentProjectController extends Controller
{
    public function __construct(
        private ContentCrawlerService $crawler,
    ) {}

    /**
     * List all content projects.
     */
    public function index()
    {
        $projects = ContentProject::where('user_id', auth()->id())
            ->withCount(['pages', 'briefs', 'gaps'])
            ->latest()
            ->get();

        return view('content.index', compact('projects'));
    }

    /**
     * Show create project form.
     */
    public function create()
    {
        return view('content.create');
    }

    /**
     * Store a new content project.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'target_audience' => 'nullable|string|max:1000',
            'brand_voice' => 'required|in:professional,casual,technical,friendly',
            'seed_urls' => 'nullable|array|max:20',
            'seed_urls.*' => 'nullable|url|max:2048',
        ]);

        $domain = strtolower(trim($validated['domain']));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim($domain, '/');

        $project = ContentProject::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'domain' => $domain,
            'target_audience' => $validated['target_audience'] ?? null,
            'brand_voice' => $validated['brand_voice'],
        ]);

        // Crawl seed URLs
        $seedUrls = array_filter($validated['seed_urls'] ?? []);
        foreach ($seedUrls as $url) {
            $page = $this->crawler->crawlUrl($project, $url);
            if ($page) {
                AnalyzeContentPageJob::dispatch($page->id);
            }
        }

        return redirect()->route('content.show', $project)
            ->with('success', "Project \"{$project->name}\" created." . (count($seedUrls) > 0 ? ' Analysis running in background.' : ''));
    }

    /**
     * Show project dashboard.
     */
    public function show(ContentProject $content)
    {
        $this->authorizeProject($content);

        $content->load(['pages', 'briefs', 'gaps']);

        $pages = $content->pages;
        $avgSeo = $pages->avg('seo_score');
        $avgReadability = $pages->avg('readability_score');
        $avgAi = $pages->avg('ai_score');

        $needsAttention = $pages->sortBy('overall_score')->take(5);

        $pendingSuggestions = \App\Models\ContentSuggestion::whereIn('content_page_id', $pages->pluck('id'))
            ->where('status', 'pending')
            ->latest()
            ->take(10)
            ->get();

        // Score distribution for chart
        $distribution = [
            '0-20' => $pages->where('overall_score', '<', 20)->count(),
            '21-40' => $pages->whereBetween('overall_score', [20, 40])->count(),
            '41-60' => $pages->whereBetween('overall_score', [40, 60])->count(),
            '61-80' => $pages->whereBetween('overall_score', [60, 80])->count(),
            '81-100' => $pages->where('overall_score', '>=', 80)->count(),
        ];

        return view('content.show', [
            'project' => $content,
            'pages' => $pages,
            'avgSeo' => $avgSeo ? round($avgSeo, 1) : null,
            'avgReadability' => $avgReadability ? round($avgReadability, 1) : null,
            'avgAi' => $avgAi ? round($avgAi, 1) : null,
            'needsAttention' => $needsAttention,
            'pendingSuggestions' => $pendingSuggestions,
            'distribution' => $distribution,
        ]);
    }

    /**
     * Delete a content project and all related data.
     */
    public function destroy(ContentProject $content)
    {
        $this->authorizeProject($content);

        $name = $content->name;

        // Delete related data (pages → scores, suggestions, readability, gaps)
        foreach ($content->pages as $page) {
            $page->scores()->delete();
            $page->suggestions()->delete();
            $page->readability()->delete();
            $page->gaps()->delete();
            $page->delete();
        }

        // Delete briefs and their sections
        foreach ($content->briefs as $brief) {
            $brief->sections()->delete();
            $brief->delete();
        }

        // Delete gaps not tied to pages
        $content->gaps()->delete();

        $content->delete();

        return redirect()->route('content.index')
            ->with('success', "Project \"{$name}\" deleted.");
    }

    private function authorizeProject(ContentProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
