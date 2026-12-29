<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') — {{ config('app.name', 'RankDraft') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased text-slate-900 bg-slate-50 flex flex-col">
    <header class="sticky top-0 z-30 bg-white border-b border-slate-200" x-data="{ mobileOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-14 items-center justify-between gap-4">
                <div class="flex items-center gap-8">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-md bg-slate-900 flex items-center justify-center">
                            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <span class="text-sm font-semibold tracking-tight text-slate-900">RankDraft</span>
                    </a>

                    <nav class="hidden md:flex items-center gap-1">
                        <a href="{{ route('dashboard') }}"
                           class="px-3 py-1.5 rounded-md text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-slate-100 text-slate-900' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50' }}">
                            Articles
                        </a>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden md:flex items-center gap-3 pl-3">
                        <span class="text-xs font-medium text-slate-600">{{ auth()->user()->name }}</span>
                        <span class="text-slate-200">|</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="text-xs font-medium text-slate-500 hover:text-slate-900 transition cursor-pointer">
                                Sign out
                            </button>
                        </form>
                    </div>

                    <button type="button"
                            @click="mobileOpen = !mobileOpen"
                            class="md:hidden p-1.5 rounded-md text-slate-500 hover:text-slate-900 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path x-show="!mobileOpen" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileOpen" x-cloak stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div x-show="mobileOpen" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1">
            <a href="{{ route('dashboard') }}" class="block px-3 py-2 rounded-md text-sm font-medium bg-slate-100 text-slate-900">Articles</a>
            <div class="pt-3 mt-2 border-t border-slate-100 flex items-center justify-between px-3">
                <div>
                    <p class="text-xs font-medium text-slate-900">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-slate-600 hover:text-slate-900">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-6" x-data="{ show: true }" x-show="show">
            <div class="flex items-center justify-between gap-4 rounded-lg bg-white border border-slate-200 px-4 py-3 text-sm text-slate-700">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 p-1 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>RankDraft &mdash; Automated SEO Blog Generator</p>
            <p>Laravel 12 Queues ({{ config('queue.default', 'database') }}) &middot; {{ config('services.gemini.model', 'gemini-3.5-flash-lite') }}</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
