<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\IssueHourlyCount;
use App\Models\Project;
use App\Models\User;
use App\Services\IssueFeedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_returns_sorted_counts_for_selected_range(): void
    {
        $user = User::factory()->create();
        $project = Project::create([
            'name' => 'Shop',
            'slug' => 'shop',
            'is_active' => true,
        ]);

        $first = Issue::create([
            'project_id' => $project->id,
            'fingerprint' => str_repeat('a', 64),
            'title' => 'Primary outage',
            'exception_class' => 'RuntimeException',
            'level' => 'error',
            'status' => Issue::STATUS_OPEN,
            'events_count' => 3,
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now(),
        ]);

        $second = Issue::create([
            'project_id' => $project->id,
            'fingerprint' => str_repeat('b', 64),
            'title' => 'Secondary outage',
            'exception_class' => 'RuntimeException',
            'level' => 'error',
            'status' => Issue::STATUS_OPEN,
            'events_count' => 1,
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now()->subHour(),
        ]);

        IssueHourlyCount::create([
            'issue_id' => $first->id,
            'bucket_start' => now()->startOfHour(),
            'count' => 3,
        ]);

        IssueHourlyCount::create([
            'issue_id' => $second->id,
            'bucket_start' => now()->startOfHour(),
            'count' => 1,
        ]);

        $response = $this
            ->actingAs($user)
            ->getJson("/issues?projectId={$project->id}&range=24h&status=open");

        $response->assertOk();
        $response->assertJsonPath('issues.0.id', $first->id);
        $response->assertJsonPath('issues.0.timeframe_count', 3);
        $response->assertJsonPath('issues.1.id', $second->id);
    }

    public function test_detail_chart_is_zero_filled_for_missing_hours(): void
    {
        $project = Project::create([
            'name' => 'Reporting',
            'slug' => 'reporting',
            'is_active' => true,
        ]);

        $issue = Issue::create([
            'project_id' => $project->id,
            'fingerprint' => str_repeat('c', 64),
            'title' => 'Detail issue',
            'exception_class' => 'Error',
            'level' => 'error',
            'status' => Issue::STATUS_OPEN,
            'events_count' => 2,
            'first_seen_at' => now()->subHours(2),
            'last_seen_at' => now(),
        ]);

        IssueHourlyCount::create([
            'issue_id' => $issue->id,
            'bucket_start' => now()->startOfHour()->subHour(),
            'count' => 2,
        ]);

        $detail = app(IssueFeedService::class)->detail($issue, '24h');

        $this->assertCount(24, $detail['chart']);
        $this->assertTrue(collect($detail['chart'])->contains(fn (array $point) => $point['count'] === 0));
    }
}
