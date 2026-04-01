<div class="grid gap-6 lg:grid-cols-[1fr_1fr]">
    <section class="panel rounded-[2rem] px-6 py-6">
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Webhook Endpoints</p>
        <h2 class="mt-2 text-2xl font-semibold tracking-tight">Alert delivery</h2>

        @if ($projects->isEmpty())
            <p class="mt-4 text-sm text-slate-500">Create a project before adding Slack or Discord webhooks.</p>
        @else
            <form class="mt-6 space-y-5" wire:submit="save">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Project</label>
                    <select class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model="projectId">
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Label</label>
                    <input class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" type="text" wire:model="name">
                    @error('name')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Provider</label>
                    <select class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" wire:model="provider">
                        <option value="slack">Slack</option>
                        <option value="discord">Discord</option>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">Webhook URL</label>
                    <input class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-orange-400" type="url" wire:model="webhookUrl">
                    @error('webhookUrl')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800" type="submit">
                    Save endpoint
                </button>
            </form>
        @endif
    </section>

    <section class="panel rounded-[2rem] px-6 py-6">
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Current Config</p>
        <div class="mt-5 space-y-4">
            @forelse ($endpoints as $endpoint)
                <article class="rounded-[1.6rem] border border-slate-200 bg-white/80 px-4 py-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="pill">{{ $endpoint->provider }}</span>
                                <p class="font-semibold">{{ $endpoint->name }}</p>
                            </div>
                            <p class="mt-2 text-sm text-slate-600">{{ $endpoint->project->name }}</p>
                            <p class="mt-1 text-xs text-slate-400">{{ $endpoint->last_tested_at ? 'Last tested '.$endpoint->last_tested_at->diffForHumans() : 'Never tested' }}</p>
                        </div>

                        <button class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50" type="button" wire:click="sendTest({{ $endpoint->id }})">
                            Send test
                        </button>
                    </div>
                </article>
            @empty
                <p class="text-sm text-slate-500">No endpoints configured yet.</p>
            @endforelse
        </div>
    </section>

    <section class="panel rounded-[2rem] px-6 py-6 lg:col-span-2">
        <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Default Rules</p>
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            @foreach ($rules as $project)
                <article class="rounded-[1.6rem] border border-slate-200 bg-white/80 px-4 py-4">
                    <h3 class="font-semibold">{{ $project->name }}</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        @foreach ($project->alertRules as $rule)
                            <li>{{ $rule->name }}</li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>
</div>
