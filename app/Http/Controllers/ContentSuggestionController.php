<?php

namespace App\Http\Controllers;

use App\Models\ContentSuggestion;
use App\Services\Content\SuggestionService;
use Illuminate\Http\Request;

class ContentSuggestionController extends Controller
{
    public function __construct(
        private SuggestionService $suggestionService,
    ) {}

    /**
     * Accept a suggestion.
     */
    public function accept(ContentSuggestion $suggestion)
    {
        $this->authorizeSuggestion($suggestion);
        $this->suggestionService->accept($suggestion);

        return back()->with('success', 'Suggestion accepted.');
    }

    /**
     * Reject a suggestion.
     */
    public function reject(ContentSuggestion $suggestion)
    {
        $this->authorizeSuggestion($suggestion);
        $this->suggestionService->reject($suggestion);

        return back()->with('success', 'Suggestion rejected.');
    }

    /**
     * Bulk accept/reject suggestions.
     */
    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:accept,reject',
            'suggestion_ids' => 'required|array',
            'suggestion_ids.*' => 'exists:content_suggestions,id',
        ]);

        $suggestions = ContentSuggestion::whereIn('id', $validated['suggestion_ids'])->get();

        foreach ($suggestions as $suggestion) {
            $this->authorizeSuggestion($suggestion);
            if ($validated['action'] === 'accept') {
                $this->suggestionService->accept($suggestion);
            } else {
                $this->suggestionService->reject($suggestion);
            }
        }

        $count = $suggestions->count();
        return back()->with('success', "{$count} suggestion(s) {$validated['action']}ed.");
    }

    private function authorizeSuggestion(ContentSuggestion $suggestion): void
    {
        $page = $suggestion->page;
        abort_unless($page && $page->project && $page->project->user_id === auth()->id(), 403);
    }
}
