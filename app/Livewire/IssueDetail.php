<?php

namespace App\Livewire;

use App\Models\Issue;
use App\Services\IssueFeedService;
use Livewire\Component;

class IssueDetail extends Component
{
    public int $issueId;
    public string $selectedRange = '24h';

    public function mount(int $issueId, string $selectedRange = '24h'): void
    {
        $this->issueId = $issueId;
        $this->selectedRange = in_array($selectedRange, ['1h', '24h', '7d'], true) ? $selectedRange : '24h';
    }

    public function render()
    {
        $issue = Issue::query()->with('project')->findOrFail($this->issueId);
        $detail = app(IssueFeedService::class)->detail($issue, $this->selectedRange);

        return view('livewire.issue-detail', [
            'issue' => $issue,
            'detail' => $detail,
        ]);
    }
}
