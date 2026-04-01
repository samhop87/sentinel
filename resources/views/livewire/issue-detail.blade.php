@php
    $latest = $detail['recent_events']->first();
    $maxChartCount = max(1, $detail['chart']->max('count'));
@endphp

<div class="space-y-6">
    <section class="panel rounded-[2rem] px-6 py-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="pill {{ $issue->status === 'resolved' ? 'status-resolved' : 'status-open' }}">{{ $issue->status }}</span>
                    <span class="pill">{{ $issue->project->name }}</span>
                    @if ($issue->culprit)
                        <span class="pill">{{ $issue->culprit }}</span>
                    @endif
                </div>

                <h2 class="mt-4 text-3xl font-semibold tracking-tight">{{ $issue->title }}</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $issue->exception_class ?: 'Error' }} · first seen {{ $issue->first_seen_at?->diffForHumans() }} · last seen {{ $issue->last_seen_at?->diffForHumans() }}
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <select class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model.live="selectedRange">
                    <option value="1h">1 hour</option>
                    <option value="24h">24 hours</option>
                    <option value="7d">7 days</option>
                </select>

                @if ($issue->status === 'resolved')
                    <form method="POST" action="{{ route('issues.reopen', $issue) }}">
                        @csrf
                        <button class="rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800" type="submit">Reopen</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('issues.resolve', $issue) }}">
                        @csrf
                        <button class="rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800" type="submit">Resolve</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <section class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
        <article class="panel rounded-[2rem] px-6 py-6">
            <div class="mb-6">
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Hourly Volume</p>
                <h3 class="mt-2 text-xl font-semibold tracking-tight">{{ strtoupper($selectedRange) }} trend</h3>
            </div>

            <div class="flex h-52 items-end gap-1 rounded-[1.75rem] border border-slate-200 bg-white/80 px-4 py-4">
                @foreach ($detail['chart'] as $point)
                    <div class="flex flex-1 flex-col items-center justify-end gap-2">
                        <div class="spark-bar w-full" style="height: {{ max(10, intval(($point['count'] / $maxChartCount) * 160)) }}px"></div>
                    </div>
                @endforeach
            </div>

            <div class="mt-3 flex justify-between text-[11px] uppercase tracking-[0.2em] text-slate-400">
                <span>{{ $detail['chart']->first()['label'] ?? '' }}</span>
                <span>{{ $detail['chart']->last()['label'] ?? '' }}</span>
            </div>
        </article>

        <article class="panel rounded-[2rem] px-6 py-6">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Latest Sample</p>
            @if ($latest)
                <div class="mt-4 space-y-4 text-sm text-slate-700">
                    <div class="rounded-[1.5rem] border border-slate-200 bg-white/80 px-4 py-4">
                        <p class="font-semibold">{{ $latest['message'] }}</p>
                        <p class="mt-2 text-slate-500">{{ \Illuminate\Support\Carbon::parse($latest['occurred_at'])->toDayDateTimeString() }}</p>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Stack trace</p>
                        <pre class="code-block">@foreach ($latest['stacktrace'] as $frame){{ ($frame['file'] ?? 'unknown').' : '.($frame['line'] ?? '?').'  '.trim(implode('::', array_filter([$frame['class'] ?? null, $frame['function'] ?? null])), ':') }}
@endforeach</pre>
                    </div>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500">No recent events in the selected range.</p>
            @endif
        </article>
    </section>

    <section class="grid gap-6 lg:grid-cols-[1.05fr_0.95fr]">
        <article class="panel rounded-[2rem] px-6 py-6">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Recent Events</p>
            <div class="mt-5 space-y-4">
                @forelse ($detail['recent_events'] as $event)
                    <div class="rounded-[1.5rem] border border-slate-200 bg-white/80 px-4 py-4">
                        <div class="flex flex-col gap-2 lg:flex-row lg:items-start lg:justify-between">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $event['message'] }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ $event['environment'] ?: 'unknown env' }} · {{ $event['exception_class'] ?: 'Error' }}</p>
                            </div>

                            <div class="text-sm text-slate-500">
                                {{ \Illuminate\Support\Carbon::parse($event['occurred_at'])->toDayDateTimeString() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No events in the current range.</p>
                @endforelse
            </div>
        </article>

        <article class="panel rounded-[2rem] px-6 py-6">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Request Context</p>
            @if ($latest)
                <div class="mt-5 space-y-4">
                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">HTTP</p>
                        <pre class="code-block">{{ json_encode($latest['request_context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">Application Context</p>
                        <pre class="code-block">{{ json_encode($latest['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">Tags</p>
                        <pre class="code-block">{{ json_encode($latest['tags'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-500">Context appears when an event lands inside the selected range.</p>
            @endif
        </article>
    </section>
</div>
