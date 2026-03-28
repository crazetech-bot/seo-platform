<?php

namespace App\Http\Controllers;

use App\Jobs\LocalSeo\SyncGbpProfileJob;
use App\Models\LocalGbpReview;
use App\Models\LocalSeoProject;
use App\Services\LocalSeo\GbpService;
use App\Services\LocalSeo\ReviewService;
use Illuminate\Http\Request;

class LocalGbpController extends Controller
{
    public function profile(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $gbp = $project->gbpProfile;

        return view('local-seo.gbp.profile', compact('project', 'gbp'));
    }

    public function insights(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $gbp = $project->gbpProfile;
        $insights = [];
        $searchTypes = ['direct' => 0, 'discovery' => 0, 'branded' => 0];

        if ($gbp) {
            $days = request('days', 30);
            $insights = $gbp->insights()
                ->where('date', '>=', now()->subDays($days))
                ->orderBy('date')
                ->get();

            $searchTypes = [
                'direct' => $insights->sum('searches_direct'),
                'discovery' => $insights->sum('searches_discovery'),
                'branded' => $insights->sum('searches_branded'),
            ];
        }

        return view('local-seo.gbp.insights', compact('project', 'gbp', 'insights', 'searchTypes'));
    }

    public function reviews(Request $request, LocalSeoProject $localSeo, ReviewService $reviewService)
    {
        $this->authorizeProject($localSeo);

        $project = $localSeo;
        $gbp = $project->gbpProfile;
        $metrics = ['total' => 0, 'avg_rating' => 0, 'response_rate' => 0,
            'sentiment' => ['positive' => 0, 'neutral' => 0, 'negative' => 0],
            'distribution' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
            'unanswered' => 0, 'top_keywords' => []];
        $reviews = collect();

        if ($gbp) {
            $metrics = $reviewService->getMetrics($gbp);

            $query = $gbp->reviews()->latest('review_date');

            if ($rating = $request->get('rating')) {
                $query->where('rating', $rating);
            }
            if ($sentiment = $request->get('sentiment')) {
                $query->where('sentiment', $sentiment);
            }
            if ($status = $request->get('status')) {
                $query->where('status', $status);
            }

            $reviews = $query->paginate(20);
        }

        return view('local-seo.gbp.reviews', compact('project', 'gbp', 'metrics', 'reviews'));
    }

    public function generateReply(LocalSeoProject $localSeo, LocalGbpReview $review, ReviewService $reviewService)
    {
        $this->authorizeProject($localSeo);

        $reply = $reviewService->generateReply($review, $localSeo->business_name);

        return response()->json(['reply' => $reply]);
    }

    public function reply(Request $request, LocalSeoProject $localSeo, LocalGbpReview $review, GbpService $gbpService)
    {
        $this->authorizeProject($localSeo);

        $validated = $request->validate(['reply_text' => 'required|string|max:4096']);

        $gbp = $localSeo->gbpProfile;
        if ($gbp) {
            $success = $gbpService->replyToReview($localSeo->user_id, $gbp, $review, $validated['reply_text']);

            if ($success) {
                return back()->with('success', 'Reply posted successfully!');
            }
        }

        // Fallback: save locally even if API fails
        $review->update([
            'owner_reply' => $validated['reply_text'],
            'reply_date' => now(),
            'status' => 'replied',
        ]);

        return back()->with('success', 'Reply saved.');
    }

    public function refresh(LocalSeoProject $localSeo)
    {
        $this->authorizeProject($localSeo);

        $localSeo->update(['status' => 'pending']);
        SyncGbpProfileJob::dispatch($localSeo);

        return back()->with('success', 'GBP sync started!');
    }

    private function authorizeProject(LocalSeoProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
