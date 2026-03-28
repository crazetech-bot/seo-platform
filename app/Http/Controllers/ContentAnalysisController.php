<?php

namespace App\Http\Controllers;

use App\Jobs\Content\AnalyzeContentPageJob;
use App\Models\ContentPage;
use App\Models\ContentProject;
use App\Services\Content\ContentCrawlerService;
use Illuminate\Http\Request;

class ContentAnalysisController extends Controller
{
    public function __construct(
        private ContentCrawlerService $crawler,
    ) {}

    /**
     * List analyzed pages for a project.
     */
    public function pages(ContentProject $content)
    {
        $this->authorizeProject($content);

        $pages = $content->pages()
            ->orderByDesc('last_analyzed_at')
            ->get();

        return view('content.pages', [
            'project' => $content,
            'pages' => $pages,
        ]);
    }

    /**
     * Show full analysis for a single page.
     */
    public function page(ContentProject $content, ContentPage $page)
    {
        $this->authorizeProject($content);

        $page->load(['scores', 'readability', 'suggestions', 'gaps']);

        $seoScore = $page->getScore('seo');
        $readabilityScore = $page->getScore('readability');
        $aiScore = $page->getScore('ai_visibility');
        $gapScore = $page->getScore('content_gap');

        $suggestions = $page->suggestions()
            ->orderByDesc('impact_score')
            ->get()
            ->groupBy('suggestion_type');

        return view('content.page', [
            'project' => $content,
            'page' => $page,
            'seoScore' => $seoScore,
            'readabilityScore' => $readabilityScore,
            'aiScore' => $aiScore,
            'gapScore' => $gapScore,
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * Analyze a URL.
     */
    public function analyze(ContentProject $content, Request $request)
    {
        $this->authorizeProject($content);

        $validated = $request->validate([
            'url' => 'required|url|max:2048',
        ]);

        $page = $this->crawler->crawlUrl($content, $validated['url']);

        if (!$page) {
            return back()->with('error', 'Failed to crawl the URL. Please check it is accessible.');
        }

        AnalyzeContentPageJob::dispatch($page->id);

        return back()->with('success', "Page crawled. Analysis running in background for: {$page->url}");
    }

    /**
     * Content gaps board.
     */
    public function gaps(ContentProject $content, Request $request)
    {
        $this->authorizeProject($content);

        $priority = $request->get('priority');
        $status = $request->get('status');

        $query = $content->gaps()->with('page')->orderByDesc('priority_score');

        if ($priority === 'high') $query->where('priority_score', '>=', 70);
        elseif ($priority === 'medium') $query->whereBetween('priority_score', [40, 69.99]);
        elseif ($priority === 'low') $query->where('priority_score', '<', 40);

        if ($status) $query->where('status', $status);

        $gaps = $query->get();

        $summary = [
            'total' => $content->gaps()->count(),
            'high' => $content->gaps()->where('priority_score', '>=', 70)->count(),
            'medium' => $content->gaps()->whereBetween('priority_score', [40, 69.99])->count(),
            'addressed' => $content->gaps()->where('status', 'addressed')->count(),
        ];

        return view('content.gaps', [
            'project' => $content,
            'gaps' => $gaps,
            'summary' => $summary,
            'currentPriority' => $priority,
            'currentStatus' => $status,
        ]);
    }

    /**
     * Delete an analyzed page and its related data.
     */
    public function destroyPage(ContentProject $content, ContentPage $page)
    {
        $this->authorizeProject($content);

        $page->scores()->delete();
        $page->suggestions()->delete();
        $page->readability()->delete();
        $page->gaps()->delete();
        $page->delete();

        return redirect()->route('content.pages', $content)
            ->with('success', 'Page removed.');
    }

    private function authorizeProject(ContentProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
