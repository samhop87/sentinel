<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\IssueEvent;
use App\Models\IssueHourlyCount;
use App\Models\ProjectKey;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IngestEventService
{
    public function __construct(
        protected FingerprintService $fingerprints,
        protected AlertService $alerts,
    ) {
    }

    public function ingest(ProjectKey $projectKey, array $payload): array
    {
        $projectKey->loadMissing('project');
        $normalized = $this->normalizePayload($payload);

        $result = DB::transaction(function () use ($projectKey, $normalized) {
            $bucketStart = $normalized['occurred_at']->copy()->startOfHour();
            $fingerprint = $this->fingerprints->make($normalized);
            $culprit = $this->fingerprints->culprit($normalized['stacktrace']);

            $issue = Issue::query()
                ->where('project_id', $projectKey->project_id)
                ->where('fingerprint', $fingerprint)
                ->lockForUpdate()
                ->first();

            $isFirstSeen = $issue === null;

            if ($issue === null) {
                $issue = new Issue([
                    'project_id' => $projectKey->project_id,
                    'fingerprint' => $fingerprint,
                    'status' => Issue::STATUS_OPEN,
                    'events_count' => 0,
                    'first_seen_at' => $normalized['occurred_at'],
                ]);
            }

            $issue->fill([
                'title' => Str::limit($normalized['message'], 220),
                'exception_class' => $normalized['exception_class'],
                'culprit' => $culprit,
                'level' => $normalized['level'],
                'last_seen_at' => $normalized['occurred_at'],
            ]);

            if (! $isFirstSeen && $issue->status === Issue::STATUS_RESOLVED) {
                $issue->status = Issue::STATUS_OPEN;
            }

            $issue->events_count++;
            $issue->save();

            $event = IssueEvent::create([
                'project_id' => $projectKey->project_id,
                'issue_id' => $issue->id,
                'occurred_at' => $normalized['occurred_at'],
                'environment' => $normalized['environment'],
                'level' => $normalized['level'],
                'message' => $normalized['message'],
                'exception_class' => $normalized['exception_class'],
                'stacktrace' => $normalized['stacktrace'],
                'request_context' => $normalized['request_context'],
                'tags' => $normalized['tags'],
                'context' => $normalized['context'],
                'route' => $normalized['route'],
                'method' => $normalized['method'],
                'url' => $normalized['url'],
                'ip_address' => $normalized['ip_address'],
                'user_identifier' => $normalized['user_identifier'],
            ]);

            $hourly = IssueHourlyCount::query()
                ->where('issue_id', $issue->id)
                ->where('bucket_start', $bucketStart)
                ->lockForUpdate()
                ->first();

            if ($hourly === null) {
                $hourly = IssueHourlyCount::create([
                    'issue_id' => $issue->id,
                    'bucket_start' => $bucketStart,
                    'count' => 1,
                ]);
            } else {
                $hourly->increment('count');
                $hourly->refresh();
            }

            $projectKey->forceFill(['last_used_at' => now()])->save();

            return [
                'issue' => $issue,
                'event' => $event,
                'hourly_count' => (int) $hourly->count,
                'bucket_start' => $bucketStart,
                'is_first_seen' => $isFirstSeen,
            ];
        });

        $this->alerts->queueAlerts(
            $result['issue'],
            $result['is_first_seen'],
            $result['hourly_count'],
            $result['bucket_start'],
        );

        return [
            'issue_id' => $result['issue']->id,
            'event_id' => $result['event']->id,
            'fingerprint' => $result['issue']->fingerprint,
            'status' => $result['issue']->status,
            'timeframe_count' => $result['hourly_count'],
            'first_seen' => $result['is_first_seen'],
        ];
    }

    protected function normalizePayload(array $payload): array
    {
        $exception = Arr::get($payload, 'exception', []);
        $request = Arr::get($payload, 'request', []);
        $occurredAt = Carbon::parse($payload['timestamp'] ?? now());
        $message = (string) ($payload['message'] ?? Arr::get($exception, 'message') ?? 'Unknown exception');

        return [
            'occurred_at' => $occurredAt,
            'environment' => (string) ($payload['environment'] ?? 'production'),
            'level' => (string) ($payload['level'] ?? 'error'),
            'message' => $message,
            'exception_class' => (string) (Arr::get($exception, 'class') ?? 'Error'),
            'stacktrace' => array_values(Arr::get($exception, 'stack', $payload['stack'] ?? [])),
            'request_context' => is_array($request) ? $request : [],
            'tags' => is_array($payload['tags'] ?? null) ? $payload['tags'] : [],
            'context' => is_array($payload['context'] ?? null) ? $payload['context'] : [],
            'route' => (string) ($request['route'] ?? ''),
            'method' => (string) ($request['method'] ?? ''),
            'url' => (string) ($request['url'] ?? ''),
            'ip_address' => (string) ($request['ip'] ?? ''),
            'user_identifier' => isset($request['user_id']) ? (string) $request['user_id'] : null,
        ];
    }
}
