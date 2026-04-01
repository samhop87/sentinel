<div class="space-y-6">
    <section class="panel rounded-[2rem] px-6 py-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Issue Feed</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight">Grouped exceptions over time</h2>
            </div>

            <div class="flex flex-wrap gap-3">
                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">Project</label>
                    <select class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model.live="selectedProjectId">
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">Range</label>
                    <select class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model.live="selectedRange">
                        <option value="1h">1 hour</option>
                        <option value="24h">24 hours</option>
                        <option value="7d">7 days</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.22em] text-slate-500">Status</label>
                    <select class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model.live="selectedStatus">
                        <option value="open">Open</option>
                        <option value="resolved">Resolved</option>
                        <option value="all">All</option>
                    </select>
                </div>
            </div>
        </div>
    </section>

    @if (! $selectedProject)
        <section class="panel rounded-[2rem] px-6 py-10 text-center">
            <p class="text-sm text-slate-600">Create a project first so your Laravel apps have a project key to send events with.</p>
            <a class="mt-4 inline-flex rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white" href="{{ route('projects.index') }}">Go to projects</a>
        </section>
    @else
        <section class="space-y-4">
            @forelse ($issues as $issue)
                <article class="panel rounded-[1.8rem] px-5 py-5">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="pill {{ $issue['status'] === 'resolved' ? 'status-resolved' : 'status-open' }}">{{ $issue['status'] }}</span>
                                <span class="pill">{{ $issue['exception_class'] ?: 'Error' }}</span>
                                @if ($issue['culprit'])
                                    <span class="pill">{{ $issue['culprit'] }}</span>
                                @endif
                            </div>

                            <h3 class="mt-4 text-lg font-semibold tracking-tight text-slate-950">{{ $issue['title'] }}</h3>

                            <div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-600">
                                <span>{{ $issue['timeframe_count'] }} in {{ $selectedRange }}</span>
                                <span>{{ $issue['events_count'] }} total</span>
                                <span>First seen {{ \Illuminate\Support\Carbon::parse($issue['first_seen_at'])->diffForHumans() }}</span>
                                <span>Last seen {{ \Illuminate\Support\Carbon::parse($issue['last_seen_at'])->diffForHumans() }}</span>
                            </div>
                        </div>

                        <a class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50" href="{{ route('issues.show', ['issue' => $issue['id'], 'range' => $selectedRange]) }}">
                            Inspect
                        </a>
                    </div>
                </article>
            @empty
                <div class="panel rounded-[2rem] px-6 py-10 text-center text-sm text-slate-500">
                    No issues match this project, status, and timeframe yet.
                </div>
            @endforelse
        </section>
    @endif
</div>
