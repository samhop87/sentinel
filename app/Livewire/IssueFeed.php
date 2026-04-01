<?php

namespace App\Livewire;

use App\Models\Issue;
use App\Models\Project;
use App\Services\IssueFeedService;
use Livewire\Component;

class IssueFeed extends Component
{
    public ?int $selectedProjectId = null;
    public string $selectedRange = '24h';
    public string $selectedStatus = Issue::STATUS_OPEN;

    public function mount(?int $selectedProjectId = null, string $selectedRange = '24h', string $selectedStatus = Issue::STATUS_OPEN): void
    {
        $this->selectedProjectId = $selectedProjectId;
        $this->selectedRange = in_array($selectedRange, ['1h', '24h', '7d'], true) ? $selectedRange : '24h';
        $this->selectedStatus = in_array($selectedStatus, ['open', 'resolved', 'all'], true) ? $selectedStatus : Issue::STATUS_OPEN;
    }

    public function render()
    {
        $projects = Project::query()->orderBy('name')->get(['id', 'name']);
        $selectedProject = $projects->firstWhere('id', $this->selectedProjectId) ?? $projects->first();
        $this->selectedProjectId = $selectedProject?->id;

        $issues = $selectedProject
            ? app(IssueFeedService::class)->feed($selectedProject, $this->selectedRange, $this->selectedStatus)
            : collect();

        return view('livewire.issue-feed', [
            'projects' => $projects,
            'issues' => $issues,
            'selectedProject' => $selectedProject,
        ]);
    }
}
