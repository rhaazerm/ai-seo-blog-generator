<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — {{ config('app.name', 'RankDraft') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-slate-900 bg-slate-50 flex flex-col justify-between">
    <header class="w-full border-b border-slate-200 bg-white">
        <div class="max-w-6xl mx-auto px-6 h-14 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <div class="w-7 h-7 rounded-md bg-slate-900 flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </div>
                <span class="text-sm font-semibold tracking-tight text-slate-900">RankDraft</span>
            </a>
            <span class="text-xs text-slate-500">Automated SEO Content Pipeline</span>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full max-w-[420px]">
            @yield('content')
        </div>
    </main>

    <footer class="w-full py-5 text-center text-xs text-slate-400">
        RankDraft &middot; Asynchronous SEO Article Generation &amp; Publishing
    </footer>
</body>
</html>
