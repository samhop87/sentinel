<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sentinel')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased">
    <div class="mx-auto min-h-screen max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="panel mb-6 rounded-[2rem] px-6 py-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Private Monitoring</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Sentinel</h1>
                    <p class="mt-1 max-w-2xl text-sm text-slate-600">
                        Self-hosted issue aggregation for Laravel apps with hourly rollups, drill-downs, and webhook alerts.
                    </p>
                </div>

                @auth
                    <nav class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-700">
                        <a class="rounded-full px-4 py-2 transition hover:bg-white/70" href="{{ route('issues.index') }}">Issues</a>
                        <a class="rounded-full px-4 py-2 transition hover:bg-white/70" href="{{ route('projects.index') }}">Projects</a>
                        <a class="rounded-full px-4 py-2 transition hover:bg-white/70" href="{{ route('settings.webhooks.index') }}">Webhooks</a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rounded-full border border-slate-200 bg-white px-4 py-2 text-slate-700 transition hover:border-slate-300 hover:bg-slate-50" type="submit">
                                Log out
                            </button>
                        </form>
                    </nav>
                @endauth
            </div>
        </header>

        @if (session('status'))
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </div>

    @livewireScripts
</body>
</html>
