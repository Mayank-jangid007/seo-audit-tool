<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Free SEO Audit Tool — Check Your Website in Seconds')</title>
    <meta name="description" content="@yield('description', 'Enter any URL and get an instant on-page SEO report: title tag, meta description, headings, image alt text, Open Graph, sitemap and more, scored out of 100.')">
    <meta property="og:title" content="Free SEO Audit Tool">
    <meta property="og:description" content="Instant on-page SEO report for any website, scored out of 100 with clear fixes.">
    <meta property="og:type" content="website">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='42' fill='%2310b981'/><text x='50' y='66' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>S</text></svg>">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-100 antialiased">
    <header class="border-b border-slate-800">
        <div class="mx-auto flex max-w-4xl items-center justify-between px-4 py-4">
            <a href="{{ route('audit.form') }}" class="flex items-center gap-2 font-semibold tracking-tight">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500 font-bold text-white">S</span>
                SEO Audit Tool
            </a>
            <span class="text-sm text-slate-400">Free on-page SEO checker</span>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-10">
        @yield('content')
    </main>

    <footer class="border-t border-slate-800 py-6">
        <p class="text-center text-sm text-slate-500">Built with Laravel, Tailwind CSS and Alpine.js</p>
    </footer>
</body>
</html>
