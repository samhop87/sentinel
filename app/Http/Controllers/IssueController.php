<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\Project;
use App\Services\IssueFeedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function index(Request $request, IssueFeedService $issues): View|JsonResponse
    {
        $projects = Project::query()->orderBy('name')->get(['id', 'name']);
        $selectedProject = $projects->firstWhere('id', (int) $request->integer('projectId')) ?? $projects->first();
        $range = $request->string('range')->toString() ?: '24h';
        $status = $request->string('status')->toString() ?: Issue::STATUS_OPEN;

        if ($request->wantsJson()) {
            abort_unless($selectedProject !== null, 404, 'No project available.');

            return response()->json([
                'project' => $selectedProject,
                'issues' => $issues->feed($selectedProject, $range, $status),
            ]);
        }

        return view('issues.index', [
            'projects' => $projects,
            'selectedProjectId' => $selectedProject?->id,
            'selectedRange' => $range,
            'selectedStatus' => $status,
        ]);
    }

    public function show(Request $request, Issue $issue, IssueFeedService $issues): View|JsonResponse
    {
        $range = $request->string('range')->toString() ?: '24h';

        if ($request->wantsJson()) {
            return response()->json($issues->detail($issue, $range));
        }

        return view('issues.show', [
            'issue' => $issue,
            'selectedRange' => $range,
        ]);
    }

    public function resolve(Request $request, Issue $issue): RedirectResponse|JsonResponse
    {
        $issue->update(['status' => Issue::STATUS_RESOLVED]);

        if ($request->wantsJson()) {
            return response()->json(['status' => $issue->status]);
        }

        return back()->with('status', 'Issue resolved.');
    }

    public function reopen(Request $request, Issue $issue): RedirectResponse|JsonResponse
    {
        $issue->update(['status' => Issue::STATUS_OPEN]);

        if ($request->wantsJson()) {
            return response()->json(['status' => $issue->status]);
        }

        return back()->with('status', 'Issue reopened.');
    }
}
