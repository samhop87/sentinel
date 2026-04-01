<?php

namespace App\Services;

use App\Jobs\SendIssueAlertJob;
use App\Models\AlertDelivery;
use App\Models\AlertRule;
use App\Models\Issue;
use App\Models\WebhookEndpoint;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class AlertService
{
    public function queueAlerts(Issue $issue, bool $isFirstSeen, int $bucketCount, Carbon $bucketStart): void
    {
        $issue->loadMissing(['project.webhookEndpoints', 'project.alertRules']);

        if ($issue->project->webhookEndpoints->where('is_active', true)->isEmpty()) {
            return;
        }

        foreach ($issue->project->alertRules->where('is_active', true) as $rule) {
            if (! $this->ruleMatches($rule, $isFirstSeen, $bucketCount)) {
                continue;
            }

            foreach ($issue->project->webhookEndpoints->where('is_active', true) as $endpoint) {
                $dedupeKey = implode(':', [
                    $rule->id,
                    $endpoint->id,
                    $issue->id,
                    $bucketStart->format('YmdH'),
                ]);

                $delivery = AlertDelivery::firstOrCreate(
                    ['dedupe_key' => $dedupeKey],
                    [
                        'alert_rule_id' => $rule->id,
                        'webhook_endpoint_id' => $endpoint->id,
                        'issue_id' => $issue->id,
                        'bucket_start' => $bucketStart,
                        'status' => 'queued',
                    ],
                );

                if ($delivery->wasRecentlyCreated) {
                    SendIssueAlertJob::dispatch($delivery->id);
                }
            }
        }
    }

    public function sendDelivery(AlertDelivery $delivery): void
    {
        $delivery->loadMissing(['rule', 'endpoint.project', 'issue']);

        try {
            $response = Http::timeout(10)->post(
                $delivery->endpoint->webhook_url,
                $this->formatPayload(
                    $delivery->endpoint,
                    $delivery->issue,
                    $delivery->rule,
                    false,
                ),
            );

            $delivery->forceFill([
                'status' => $response->successful() ? 'sent' : 'failed',
                'response_code' => $response->status(),
                'response_body' => $response->body(),
                'error_message' => $response->successful() ? null : $response->body(),
                'sent_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            $delivery->forceFill([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'sent_at' => now(),
            ])->save();
        }
    }

    public function sendTest(WebhookEndpoint $endpoint): void
    {
        Http::timeout(10)->post($endpoint->webhook_url, $this->formatTestPayload($endpoint));

        $endpoint->forceFill([
            'last_tested_at' => now(),
        ])->save();
    }

    protected function ruleMatches(AlertRule $rule, bool $isFirstSeen, int $bucketCount): bool
    {
        return match ($rule->type) {
            AlertRule::TYPE_FIRST_SEEN => $isFirstSeen,
            AlertRule::TYPE_HOURLY_THRESHOLD => $bucketCount >= (int) $rule->threshold,
            default => false,
        };
    }

    protected function formatPayload(WebhookEndpoint $endpoint, Issue $issue, AlertRule $rule, bool $test): array
    {
        $title = $test
            ? "Sentinel test notification for {$endpoint->project->name}"
            : "{$endpoint->project->name}: {$issue->title}";

        $body = $test
            ? 'The webhook is configured and reachable.'
            : implode("\n", [
                "Rule: {$rule->name}",
                "Status: {$issue->status}",
                "Issue: {$issue->title}",
                "First seen: {$issue->first_seen_at?->toDateTimeString()}",
                "Last seen: {$issue->last_seen_at?->toDateTimeString()}",
                "Open in Sentinel: ".route('issues.show', $issue),
            ]);

        if ($endpoint->provider === WebhookEndpoint::PROVIDER_DISCORD) {
            return ['content' => "**{$title}**\n{$body}"];
        }

        return ['text' => "*{$title}*\n{$body}"];
    }

    protected function formatTestPayload(WebhookEndpoint $endpoint): array
    {
        return $this->formatPayload(
            $endpoint,
            $endpoint->project->issues()->latest('last_seen_at')->first() ?? new Issue([
                'title' => 'Webhook connectivity test',
                'status' => Issue::STATUS_OPEN,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
            ]),
            new AlertRule(['name' => 'Test notification']),
            true,
        );
    }
}
