<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\IssueEvent;
use App\Models\IssueHourlyCount;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IssueFeedService
{
    public function feed(Project $project, string $range, string $status = Issue::STATUS_OPEN): Collection
    {
        $since = $this->rangeStart($range);

        $countSubquery = IssueHourlyCount::query()
            ->selectRaw('issue_id, SUM(count) as timeframe_count')
            ->where('bucket_start', '>=', $since)
            ->groupBy('issue_id');

        $issues = Issue::query()
            ->where('project_id', $project->id)
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->leftJoinSub($countSubquery, 'timeframe_counts', fn ($join) => $join->on('issues.id', '=', 'timeframe_counts.issue_id'))
            ->select('issues.*')
            ->selectRaw('COALESCE(timeframe_counts.timeframe_count, 0) as timeframe_count')
            ->orderByDesc('timeframe_count')
            ->orderByDesc('last_seen_at')
            ->get();

        return $issues->map(fn (Issue $issue) => $this->serializeIssue($issue));
    }

    public function detail(Issue $issue, string $range): array
    {
        $since = $this->rangeStart($range);
        $recentEvents = IssueEvent::query()
            ->where('issue_id', $issue->id)
            ->where('occurred_at', '>=', $since)
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();

        $chart = IssueHourlyCount::query()
            ->where('issue_id', $issue->id)
            ->where('bucket_start', '>=', $since)
            ->orderBy('bucket_start')
            ->get()
            ->keyBy(fn (IssueHourlyCount $count) => $count->bucket_start->format('Y-m-d H:00:00'));

        $points = collect();
        $cursor = $since->copy();
        $hours = $this->rangeHours($range);

        for ($i = 0; $i < $hours; $i++) {
            $key = $cursor->format('Y-m-d H:00:00');
            $points->push([
                'label' => $cursor->format($hours > 24 ? 'D H:i' : 'H:i'),
                'count' => (int) ($chart[$key]->count ?? 0),
                'bucket_start' => $cursor->toIso8601String(),
            ]);

            $cursor->addHour();
        }

        return [
            'issue' => $this->serializeIssue($issue),
            'chart' => $points,
            'recent_events' => $recentEvents->map(fn (IssueEvent $event) => [
                'id' => $event->id,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
                'environment' => $event->environment,
                'message' => $event->message,
                'exception_class' => $event->exception_class,
                'stacktrace' => $event->stacktrace ?? [],
                'request_context' => $event->request_context ?? [],
                'tags' => $event->tags ?? [],
                'context' => $event->context ?? [],
                'route' => $event->route,
                'method' => $event->method,
                'url' => $event->url,
                'user_identifier' => $event->user_identifier,
            ]),
            'range' => $range,
        ];
    }

    public function rangeHours(string $range): int
    {
        return match ($range) {
            '1h' => 1,
            '7d' => 168,
            default => 24,
        };
    }

    public function rangeStart(string $range): Carbon
    {
        return now()->startOfHour()->subHours($this->rangeHours($range) - 1);
    }

    protected function serializeIssue(Issue $issue): array
    {
        return [
            'id' => $issue->id,
            'project_id' => $issue->project_id,
            'fingerprint' => $issue->fingerprint,
            'title' => $issue->title,
            'exception_class' => $issue->exception_class,
            'culprit' => $issue->culprit,
            'level' => $issue->level,
            'status' => $issue->status,
            'events_count' => (int) $issue->events_count,
            'timeframe_count' => (int) ($issue->getAttribute('timeframe_count') ?? 0),
            'first_seen_at' => $issue->first_seen_at?->toIso8601String(),
            'last_seen_at' => $issue->last_seen_at?->toIso8601String(),
        ];
    }
}
