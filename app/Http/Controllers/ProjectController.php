<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Models\Issue;
use App\Models\Project;
use App\Support\ProjectProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $projects = Project::query()
            ->with(['keys', 'alertRules', 'webhookEndpoints'])
            ->withCount([
                'issues as open_issues_count' => fn ($query) => $query->where('status', Issue::STATUS_OPEN),
                'issues as resolved_issues_count' => fn ($query) => $query->where('status', Issue::STATUS_RESOLVED),
            ])
            ->orderBy('name')
            ->get();

        if ($request->wantsJson()) {
            return response()->json($projects);
        }

        return view('projects.index', [
            'projects' => $projects,
        ]);
    }

    public function store(StoreProjectRequest $request, ProjectProvisioner $provisioner): RedirectResponse|JsonResponse
    {
        $project = $provisioner->create(
            $request->string('name')->toString(),
            $request->string('description')->toString() ?: null,
        );

        if ($request->wantsJson()) {
            return response()->json($project->load(['keys', 'alertRules']), 201);
        }

        return redirect()
            ->route('projects.index')
            ->with('project-created-key', $project->keys->first()?->key)
            ->with('status', "Created {$project->name}.");
    }
}
