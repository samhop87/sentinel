<?php

namespace Tests\Feature;

use App\Models\WebhookEndpoint;
use App\Support\ProjectProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlertingTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_seen_and_threshold_alerts_are_deduplicated(): void
    {
        Http::fake([
            'https://hooks.example.test/*' => Http::response(['ok' => true], 200),
        ]);

        $project = app(ProjectProvisioner::class)->create('Storefront');
        $key = $project->keys->first()->key;

        WebhookEndpoint::create([
            'project_id' => $project->id,
            'name' => 'Primary Slack',
            'provider' => WebhookEndpoint::PROVIDER_SLACK,
            'webhook_url' => 'https://hooks.example.test/slack',
            'is_active' => true,
        ]);

        $payload = [
            'timestamp' => now()->toIso8601String(),
            'environment' => 'production',
            'message' => 'Checkout failed',
            'exception' => [
                'class' => \RuntimeException::class,
                'message' => 'Checkout failed',
                'stack' => [
                    ['file' => base_path('app/Checkout/ProcessOrder.php'), 'line' => 12, 'function' => 'handle', 'class' => 'App\\Checkout\\ProcessOrder'],
                ],
            ],
        ];

        $this->postJson('/ingest/events', $payload, ['X-Project-Key' => $key])->assertAccepted();

        for ($i = 0; $i < 9; $i++) {
            $this->postJson('/ingest/events', $payload, ['X-Project-Key' => $key])->assertAccepted();
        }

        Http::assertSentCount(2);
    }
}
