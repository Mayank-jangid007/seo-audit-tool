@extends('layout')

@section('content')
    <div class="mx-auto max-w-2xl text-center">
        <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">
            How healthy is your website's <span class="text-emerald-400">SEO?</span>
        </h1>
        <p class="mt-4 text-lg text-slate-400">
            Enter any URL and get an instant on-page SEO report — title tag, meta description,
            headings, image alt text, social tags and more, scored out of 100 with clear fixes.
        </p>
    </div>

    <div class="mx-auto mt-10 max-w-2xl" x-data="{ loading: false }">
        <form method="POST" action="{{ route('audit.run') }}" @submit="loading = true"
              class="rounded-2xl border border-slate-800 bg-slate-900 p-4 shadow-xl sm:p-6">
            @csrf
            <label for="url" class="mb-2 block text-left text-sm font-medium text-slate-300">Website URL</label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <input type="text" name="url" id="url" x-ref="urlInput" value="{{ old('url') }}"
                       placeholder="e.g. https://example.com"
                       class="w-full flex-1 rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-slate-100 placeholder-slate-500 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                       required>
                <button type="submit" :disabled="loading"
                        class="rounded-xl bg-emerald-500 px-6 py-3 font-semibold text-white transition hover:bg-emerald-400 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!loading">Run audit</span>
                    <span x-show="loading" x-cloak>Checking…</span>
                </button>
            </div>
            @error('url')
                <p class="mt-3 text-left text-sm text-red-400">{{ $message }}</p>
            @enderror
            <p class="mt-4 text-left text-sm text-slate-500">
                Try it on
                <button type="button" class="font-medium text-emerald-400 hover:underline"
                        @click="$refs.urlInput.value = 'https://xcalibur.digital'">xcalibur.digital</button>
                — or any site you like.
            </p>
        </form>

        <div class="mt-10 grid gap-4 text-left sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-emerald-400">17 checks</h2>
                <p class="mt-1 text-sm text-slate-400">The on-page basics that decide whether Google can read and rank a page.</p>
            </div>
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-emerald-400">Score out of 100</h2>
                <p class="mt-1 text-sm text-slate-400">One clear number, with the points each check earned and why.</p>
            </div>
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold text-emerald-400">Fixes included</h2>
                <p class="mt-1 text-sm text-slate-400">Every failed check comes with a plain-English suggestion to fix it.</p>
            </div>
        </div>
    </div>
@endsection
