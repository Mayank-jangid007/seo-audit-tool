@extends('layout')

@section('title', 'SEO Audit Report — ' . parse_url($report['final_url'], PHP_URL_HOST))

@section('content')
    @php
        $score = $report['score'];
        $max = $report['max_score'];
        $percent = $max > 0 ? (int) round(($score / $max) * 100) : 0;
        $color = $percent >= 80 ? '#10b981' : ($percent >= 50 ? '#f59e0b' : '#ef4444');
        $circumference = 2 * M_PI * 54;
        $offset = $circumference - ($percent / 100) * $circumference;
        $passed = collect($report['checks'])->where('status', 'pass')->count();
        $warnings = collect($report['checks'])->where('status', 'warning')->count();
        $failed = collect($report['checks'])->where('status', 'fail')->count();
    @endphp

    <div class="flex flex-col items-center gap-8 sm:flex-row">
        <div class="relative h-40 w-40 shrink-0">
            <svg class="h-40 w-40 -rotate-90" viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="54" fill="none" stroke="#1e293b" stroke-width="10" />
                <circle cx="60" cy="60" r="54" fill="none" stroke="{{ $color }}" stroke-width="10"
                        stroke-linecap="round" stroke-dasharray="{{ $circumference }}"
                        stroke-dashoffset="{{ $offset }}" />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-4xl font-bold">{{ $score }}</span>
                <span class="text-sm text-slate-400">out of {{ $max }}</span>
            </div>
        </div>

        <div class="text-center sm:text-left">
            <h1 class="text-2xl font-bold tracking-tight">Audit report</h1>
            <p class="mt-1 break-all text-emerald-400">{{ $report['final_url'] }}</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2 text-sm sm:justify-start">
                <span class="rounded-full bg-emerald-500/10 px-3 py-1 font-medium text-emerald-400">{{ $passed }} passed</span>
                <span class="rounded-full bg-amber-500/10 px-3 py-1 font-medium text-amber-400">{{ $warnings }} warnings</span>
                <span class="rounded-full bg-red-500/10 px-3 py-1 font-medium text-red-400">{{ $failed }} failed</span>
                <span class="rounded-full bg-slate-800 px-3 py-1 text-slate-300">Response {{ $report['stats']['response_ms'] }} ms</span>
                <span class="rounded-full bg-slate-800 px-3 py-1 text-slate-300">Page {{ $report['stats']['size_kb'] }} KB</span>
            </div>
            <a href="{{ route('audit.form') }}" class="mt-5 inline-block rounded-xl bg-slate-800 px-5 py-2.5 font-medium text-slate-100 transition hover:bg-slate-700">
                Audit another site
            </a>
        </div>
    </div>

    <div class="mt-10 space-y-3">
        @foreach ($report['checks'] as $check)
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        @if ($check['status'] === 'pass')
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-sm font-bold text-emerald-400">✓</span>
                        @elseif ($check['status'] === 'warning')
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-sm font-bold text-amber-400">!</span>
                        @else
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-red-500/15 text-sm font-bold text-red-400">✕</span>
                        @endif
                        <div>
                            <h2 class="font-semibold">{{ $check['label'] }}</h2>
                            <p class="mt-0.5 text-sm text-slate-400">{{ $check['detail'] }}</p>
                            @if ($check['tip'])
                                <p class="mt-2 text-sm text-slate-300"><span class="font-medium text-emerald-400">Fix:</span> {{ $check['tip'] }}</p>
                            @endif
                        </div>
                    </div>
                    <span class="shrink-0 text-sm font-medium text-slate-400">{{ $check['score'] }}/{{ $check['max'] }}</span>
                </div>
            </div>
        @endforeach
    </div>
@endsection
