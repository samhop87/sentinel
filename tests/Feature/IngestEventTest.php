<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\IssueEvent;
use App\Models\IssueHourlyCount;
use App\Support\ProjectProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_project_key_is_rejected(): void
    {
        $response = $this->postJson('/ingest/events', [
            'message' => 'Boom',
        ], [
            'X-Project-Key' => 'invalid',
        ]);

        $response->assertUnauthorized();
    }

    public function test_repeated_exceptions_group_into_one_issue_and_increment_hourly_counts(): void
    {
        $project = app(ProjectProvisioner::class)->create('Billing API');
        $key = $project->keys->first()->key;

        $payload = [
            'timestamp' => now()->toIso8601String(),
            'environment' => 'production',
            'message' => 'Payment gateway exploded',
            'exception' => [
                'class' => \RuntimeException::class,
                'message' => 'Payment gateway exploded',
                'stack' => [
                    ['file' => base_path('app/Services/ChargeCard.php'), 'line' => 42, 'function' => 'handle', 'class' => 'App\\Services\\ChargeCard'],
                ],
            ],
            'request' => [
                'method' => 'POST',
                'url' => 'https://example.test/payments',
                'route' => 'payments.charge',
                'user_id' => '42',
            ],
        ];

        $this->postJson('/ingest/events', $payload, ['X-Project-Key' => $key])->assertAccepted();
        $this->postJson('/ingest/events', $payload, ['X-Project-Key' => $key])->assertAccepted();

        $this->assertDatabaseCount('issues', 1);
        $this->assertDatabaseCount('issue_events', 2);
        $this->assertDatabaseCount('issue_hourly_counts', 1);

        $issue = Issue::first();

        $this->assertSame(2, $issue->events_count);
        $this->assertSame(Issue::STATUS_OPEN, $issue->status);
        $this->assertSame(2, IssueEvent::query()->where('issue_id', $issue->id)->count());
        $this->assertSame(2, (int) IssueHourlyCount::first()->count);
    }
}
