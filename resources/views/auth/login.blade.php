@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="mx-auto max-w-xl">
        <section class="panel rounded-[2rem] px-6 py-8 sm:px-8">
            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-500">Admin Access</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight">Sign in to your monitor</h2>
                <p class="mt-2 text-sm text-slate-600">
                    This MVP assumes a single private admin account created with <code>php artisan sentinel:create-admin</code>.
                </p>
            </div>

            <form method="POST" action="{{ route('session.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="email">Email</label>
                    <input
                        class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-orange-400"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                    @error('email')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="password">Password</label>
                    <input
                        class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-orange-400"
                        id="password"
                        name="password"
                        type="password"
                        required
                    >
                </div>

                <button class="inline-flex w-full items-center justify-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white transition hover:bg-slate-800" type="submit">
                    Sign in
                </button>
            </form>
        </section>
    </div>
@endsection
