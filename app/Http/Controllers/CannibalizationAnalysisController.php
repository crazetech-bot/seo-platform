<?php

namespace App\Http\Controllers;

use App\Jobs\Cannibalization\DetectCannibalizationJob;
use App\Models\CannibalizationGroup;
use App\Models\CannibalizationProject;
use App\Services\Cannibalization\AiCannibalizationService;
use Illuminate\Http\Request;

class CannibalizationAnalysisController extends Controller
{
    public function groups(CannibalizationProject $cannibalization)
    {
        $this->authorizeProject($cannibalization);

        $query = $cannibalization->groups();

        if (request('severity') && in_array(request('severity'), ['critical', 'high', 'medium', 'low'])) {
            $query->where('severity', request('severity'));
        }

        if (request('status') && in_array(request('status'), ['open', 'reviewing', 'resolved', 'ignored'])) {
            $query->where('status', request('status'));
        }

        $groups = $query->orderByRaw("FIELD(severity, 'critical', 'high', 'medium', 'low')")
            ->orderByDesc('total_clicks')
            ->paginate(25)
            ->withQueryString();

        return view('cannibalization.groups', compact('cannibalization', 'groups'));
    }

    public function groupDetail(CannibalizationProject $cannibalization, CannibalizationGroup $group)
    {
        $this->authorizeProject($cannibalization);
        abort_unless($group->cannibalization_project_id === $cannibalization->id, 404);

        $group->load('urls');

        $recommendation = null;
        if ($group->ai_recommendation) {
            $recommendation = json_decode($group->ai_recommendation, true);
        }

        return view('cannibalization.group-detail', compact('cannibalization', 'group', 'recommendation'));
    }

    public function updateGroup(Request $request, CannibalizationProject $cannibalization, CannibalizationGroup $group)
    {
        $this->authorizeProject($cannibalization);
        abort_unless($group->cannibalization_project_id === $cannibalization->id, 404);

        $validated = $request->validate([
            'status' => 'required|in:open,reviewing,resolved,ignored',
        ]);

        $group->update(['status' => $validated['status']]);

        return redirect()->back()->with('success', 'Group status updated.');
    }

    public function aiRecommend(CannibalizationProject $cannibalization, CannibalizationGroup $group, AiCannibalizationService $ai)
    {
        $this->authorizeProject($cannibalization);
        abort_unless($group->cannibalization_project_id === $cannibalization->id, 404);

        $result = $ai->generateRecommendation($group);

        if ($result) {
            $group->update(['ai_recommendation' => json_encode($result)]);
            return redirect()->back()->with('success', 'AI recommendation generated successfully.');
        }

        return redirect()->back()->with('error', 'Failed to generate AI recommendation. Please try again.');
    }

    public function refresh(CannibalizationProject $cannibalization)
    {
        $this->authorizeProject($cannibalization);

        DetectCannibalizationJob::dispatch($cannibalization);

        return redirect()->back()->with('success', 'Re-analysis started! This may take a few minutes.');
    }

    public function status(CannibalizationProject $cannibalization)
    {
        $this->authorizeProject($cannibalization);

        return response()->json([
            'status' => $cannibalization->status,
            'total_groups' => $cannibalization->total_groups,
            'total_affected_urls' => $cannibalization->total_affected_urls,
        ]);
    }

    private function authorizeProject(CannibalizationProject $project): void
    {
        abort_unless($project->user_id === auth()->id(), 403);
    }
}
