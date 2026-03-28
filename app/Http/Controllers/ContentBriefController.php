<?php

namespace App\Http\Controllers;

use App\Models\ContentBrief;
use App\Models\ContentProject;
use App\Services\Content\BriefGeneratorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ContentBriefController extends Controller
{
    public function __construct(
        private BriefGeneratorService $briefService,
    ) {}

    /**
     * List all briefs for a project.
     */
    public function index(ContentProject $content)
    {
        $this->authorizeProject($content);

        $briefs = $content->briefs()->latest()->get();

        return view('content.briefs.index', [
            'project' => $content,
            'briefs' => $briefs,
        ]);
    }

    /**
     * Show brief generator form.
     */
    public function create(ContentProject $content)
    {
        $this->authorizeProject($content);

        return view('content.briefs.create', [
            'project' => $content,
            'aiConfigured' => $this->briefService->isConfigured(),
        ]);
    }

    /**
     * Generate a new brief.
     */
    public function store(ContentProject $content, Request $request)
    {
        $this->authorizeProject($content);

        $validated = $request->validate([
            'keyword' => 'required|string|max:255',
            'content_type' => 'required|in:blog,landing_page,comparison,faq,guide,product',
            'target_audience' => 'nullable|string|max:500',
            'brand_voice' => 'nullable|in:professional,casual,technical,friendly',
            'target_url' => 'nullable|url|max:2048',
            'competitor_urls' => 'nullable|array|max:5',
            'competitor_urls.*' => 'nullable|url|max:2048',
        ]);

        $input = [
            'keyword' => $validated['keyword'],
            'content_type' => $validated['content_type'],
            'target_audience' => $validated['target_audience'] ?? $content->target_audience,
            'brand_voice' => $validated['brand_voice'] ?? $content->brand_voice,
            'target_url' => $validated['target_url'] ?? null,
            'competitor_urls' => array_filter($validated['competitor_urls'] ?? []),
        ];

        $brief = $this->briefService->generateBrief($content, $input);

        if (!$brief) {
            return back()->with('error', 'Failed to generate brief. Check your API key and try again.');
        }

        return redirect()->route('content.briefs.show', [$content, $brief])
            ->with('success', 'Content brief generated successfully!');
    }

    /**
     * View a brief.
     */
    public function show(ContentProject $content, ContentBrief $brief)
    {
        $this->authorizeProject($content);
        $brief->load('sections');

        return view('content.briefs.show', [
            'project' => $content,
            'brief' => $brief,
        ]);
    }

    /**
     * Edit a brief.
     */
    public function edit(ContentProject $content, ContentBrief $brief)
    {
        $this->authorizeProject($content);
        $brief->load('sections');

        return view('content.briefs.edit', [
            'project' => $content,
            'brief' => $brief,
        ]);
    }

    /**
     * Update a brief.
     */
    public function update(ContentProject $content, ContentBrief $brief, Request $request)
    {
        $this->authorizeProject($content);

        $validated = $request->validate([
            'status' => 'nullable|in:draft,in_progress,published,optimized',
            'sections' => 'nullable|array',
            'sections.*.id' => 'required|exists:content_brief_sections,id',
            'sections.*.heading' => 'required|string|max:255',
            'sections.*.talking_points' => 'nullable|array',
            'sections.*.word_count_target' => 'nullable|integer|min:0',
        ]);

        if (isset($validated['status'])) {
            $brief->update(['status' => $validated['status']]);
        }

        if (!empty($validated['sections'])) {
            foreach ($validated['sections'] as $sectionData) {
                $brief->sections()->where('id', $sectionData['id'])->update([
                    'heading' => $sectionData['heading'],
                    'talking_points' => $sectionData['talking_points'] ?? [],
                    'word_count_target' => $sectionData['word_count_target'] ?? 200,
                ]);
            }
        }

        return redirect()->route('content.briefs.show', [$content, $brief])
            ->with('success', 'Brief updated.');
    }

    /**
     * Export brief as PDF.
     */
    public function export(ContentProject $content, ContentBrief $brief)
    {
        $this->authorizeProject($content);
        $brief->load('sections');

        $pdf = Pdf::loadView('content.briefs.pdf', [
            'project' => $content,
            'brief' => $brief,
        ]);

        $filename = 'brief-' . \Str::slug($brief->keyword) . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Delete a brief and its sections.
     */
    public function destroy(ContentProject $content, ContentBrief $brief)
    {
        $this->authorizeProject($content);

        $brief->sections()->delete();
        $brief->delete();

        return redirect()->route('content.briefs.index', $content)
            ->with('success', 'Brief deleted.');
    }

    private function authorizeProject(ContentProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
