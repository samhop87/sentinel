<?php

namespace App\Livewire;

use App\Models\Project;
use App\Models\WebhookEndpoint;
use App\Services\AlertService;
use Livewire\Component;

class WebhookSettings extends Component
{
    public ?int $projectId = null;
    public string $name = '';
    public string $provider = WebhookEndpoint::PROVIDER_SLACK;
    public string $webhookUrl = '';

    public function mount(): void
    {
        $this->projectId = Project::query()->orderBy('name')->value('id');
    }

    public function save(): void
    {
        $this->validate([
            'projectId' => ['required', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:80'],
            'provider' => ['required', 'in:slack,discord'],
            'webhookUrl' => ['required', 'url', 'max:2000'],
        ]);

        WebhookEndpoint::create([
            'project_id' => $this->projectId,
            'name' => $this->name,
            'provider' => $this->provider,
            'webhook_url' => $this->webhookUrl,
            'is_active' => true,
        ]);

        $this->reset(['name', 'provider', 'webhookUrl']);
        $this->provider = WebhookEndpoint::PROVIDER_SLACK;

        session()->flash('status', 'Webhook endpoint saved.');
    }

    public function sendTest(int $endpointId, AlertService $alerts): void
    {
        $endpoint = WebhookEndpoint::query()->with('project')->findOrFail($endpointId);
        $alerts->sendTest($endpoint);

        session()->flash('status', 'Test notification sent.');
    }

    public function render()
    {
        return view('livewire.webhook-settings', [
            'projects' => Project::query()->orderBy('name')->get(),
            'endpoints' => WebhookEndpoint::query()->with('project')->latest()->get(),
            'rules' => Project::query()->with('alertRules')->orderBy('name')->get(),
        ]);
    }
}
