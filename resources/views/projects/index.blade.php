@extends('layouts.app')

@section('title', 'Projects')

@section('content')
    <div class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
        <section class="panel rounded-[2rem] px-6 py-6">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">Projects</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight">Registered apps</h2>
                </div>
            </div>

            @if (session('project-created-key'))
                <div class="mb-6 rounded-2xl border border-orange-200 bg-orange-50 px-4 py-4 text-sm text-orange-900">
                    <p class="font-semibold">New project key</p>
                    <code class="mt-2 block overflow-x-auto rounded-xl bg-white px-3 py-3 text-xs">{{ session('project-created-key') }}</code>
                </div>
            @endif

            <div class="space-y-4">
                @forelse ($projects as $project)
                    <article class="rounded-[1.75rem] border border-slate-200 bg-white/80 px-5 py-5">
                        <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-semibold">{{ $project->name }}</h3>
                                    <span class="pill">{{ $project->slug }}</span>
                                </div>

                                @if ($project->description)
                                    <p class="mt-2 text-sm text-slate-600">{{ $project->description }}</p>
                                @endif

                                <div class="mt-4 flex flex-wrap gap-3 text-sm text-slate-600">
                                    <span>{{ $project->open_issues_count }} open</span>
                                    <span>{{ $project->resolved_issues_count }} resolved</span>
                                    <span>{{ $project->webhookEndpoints->count() }} webhooks</span>
                                </div>
                            </div>

                            <a class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-orange-300 hover:bg-orange-50" href="{{ route('issues.index', ['projectId' => $project->id]) }}">
                                View feed
                            </a>
                        </div>

                        <div class="mt-5 grid gap-4 lg:grid-cols-2">
                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Primary key</p>
                                <code class="block overflow-x-auto rounded-2xl bg-slate-950 px-4 py-3 text-xs text-slate-100">{{ $project->keys->first()?->key }}</code>
                            </div>

                            <div>
                                <p class="mb-2 text-xs font-semibold uppercase tracking-[0.24em] text-slate-500">Default alerts</p>
                                <ul class="space-y-2 text-sm text-slate-700">
                                    @foreach ($project->alertRules as $rule)
                                        <li>{{ $rule->name }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-[1.75rem] border border-dashed border-slate-300 px-6 py-10 text-center text-sm text-slate-500">
                        No projects yet. Create one to get an ingest key and start collecting issues.
                    </div>
                @endforelse
            </div>
        </section>

        <section class="panel rounded-[2rem] px-6 py-6">
            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-slate-500">New Project</p>
            <h2 class="mt-2 text-2xl font-semibold tracking-tight">Add an app</h2>

            <form class="mt-6 space-y-5" method="POST" action="{{ route('projects.store') }}">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="name">Project name</label>
                    <input class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-orange-400" id="name" name="name" type="text" value="{{ old('name') }}" required>
                    @error('name')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="description">Description</label>
                    <textarea class="min-h-28 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-orange-400" id="description" name="description">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button class="inline-flex items-center justify-center rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800" type="submit">
                    Create project
                </button>
            </form>
        </section>
    </div>
@endsection
