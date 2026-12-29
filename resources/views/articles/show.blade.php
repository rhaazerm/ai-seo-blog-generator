@extends('layouts.app')

@section('title', $article->title ?: $article->target_keyword)

@section('content')
    <div class="space-y-6"
         x-data="articleWorkspace({
            initialStatus: @js($article->status),
            statusUrl: @js(route('articles.status', $article)),
            rawMarkdown: @js($article->content_markdown ?? '')
         })"
         x-init="initPolling()">

        {{-- Top Bar --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">&larr; Back to Articles</a>
                <h1 class="mt-1.5 text-xl font-semibold tracking-tight text-slate-900">
                    {{ $article->title ?: 'Generating: '.$article->target_keyword }}
                </h1>
                <p class="mt-0.5 text-xs text-slate-500 flex flex-wrap items-center gap-2">
                    <span>Keyword: <strong class="font-medium text-slate-700">{{ $article->target_keyword }}</strong></span>
                    <span class="text-slate-300">&middot;</span>
                    <span>{{ $article->tone }}</span>
                    @if ($article->status === 'completed')
                        <span class="text-slate-300">&middot;</span>
                        <span class="tabular-nums">{{ number_format($article->word_count) }} words</span>
                        <span class="text-slate-300">&middot;</span>
                        <span class="tabular-nums">{{ $article->reading_time_minutes }} min read</span>
                    @endif
                </p>
            </div>

            @if ($article->status === 'completed')
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="copyMarkdown()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition cursor-pointer"
                            x-text="copied ? 'Copied Markdown' : 'Copy Markdown'">
                    </button>
                    <a href="{{ route('articles.export.md', $article) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-medium transition">
                        Download .md
                    </a>
                    <a href="{{ route('articles.export.html', $article) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition">
                        Download .html
                    </a>
                </div>
            @endif
        </div>

        {{-- STATE 1: PENDING / PROCESSING — Real-Time 3s Alpine.js Polling --}}
        @if ($article->isInProgress())
            <div class="bg-white rounded-xl border border-slate-200 p-8 sm:p-10 max-w-2xl mx-auto text-center space-y-6">
                <div class="w-10 h-10 mx-auto rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center">
                    <svg class="w-5 h-5 text-indigo-600 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-900"
                        x-text="status === 'processing' ? 'Writing long-form SEO article...' : 'Waiting for background queue worker...'">
                    </h2>
                    <p class="mt-1.5 text-sm text-slate-500">
                        Automatically polling every <span class="font-medium text-slate-700 tabular-nums">3 seconds</span> until generation completes.
                    </p>
                </div>

                {{-- Status Stepper --}}
                <div class="grid grid-cols-3 gap-3 text-left max-w-lg mx-auto pt-2">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-medium text-slate-500">1. Queued</p>
                        <p class="text-xs font-semibold text-emerald-700 mt-0.5">Dispatched</p>
                    </div>
                    <div class="rounded-lg border p-3"
                         :class="status === 'processing' ? 'border-indigo-600 bg-white' : 'border-slate-200 bg-slate-50'">
                        <p class="text-[11px] font-medium text-slate-500">2. AI Generation</p>
                        <p class="text-xs font-semibold mt-0.5"
                           :class="status === 'processing' ? 'text-indigo-600' : 'text-slate-400'"
                           x-text="status === 'processing' ? 'In progress...' : 'Waiting'"></p>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[11px] font-medium text-slate-500">3. Ready</p>
                        <p class="text-xs font-semibold text-slate-400 mt-0.5">Pending</p>
                    </div>
                </div>

                <div class="text-xs text-slate-400 tabular-nums">
                    Current status: <span class="font-mono text-slate-700" x-text="status"></span>
                    &middot;
                    Checks: <span x-text="pollCount"></span>
                </div>

                @if ($queueConnection === 'database')
                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-left text-xs text-slate-600 space-y-1.5">
                        <p class="font-medium text-slate-800">Running locally?</p>
                        <p>
                            Ensure a Laravel queue worker is active in a second terminal window so queued database jobs process automatically:
                        </p>
                        <pre class="rounded bg-white border border-slate-200 px-3 py-2 font-mono text-[11px] text-slate-800 overflow-x-auto"><code>php artisan queue:work --tries=2 --timeout=150</code></pre>
                    </div>
                @endif
            </div>

        {{-- STATE 2: FAILED --}}
        @elseif ($article->status === 'failed')
            <div class="bg-white rounded-xl border border-red-200 p-6 sm:p-8 max-w-2xl mx-auto space-y-4">
                <div class="flex items-start gap-3">
                    <span class="w-2 h-2 rounded-full bg-red-500 mt-1.5 shrink-0"></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Article Generation Failed</h2>
                        <p class="mt-1 text-xs text-red-700 leading-relaxed">
                            {{ $article->error_message ?: 'The background job encountered an error while contacting the AI provider.' }}
                        </p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                    <form method="POST" action="{{ route('articles.destroy', $article) }}" onsubmit="return confirm('Delete this failed draft?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-slate-500 hover:text-red-600 cursor-pointer">Delete draft</button>
                    </form>

                    <form method="POST" action="{{ route('articles.retry', $article) }}">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium transition cursor-pointer">
                            Retry Generation
                        </button>
                    </form>
                </div>
            </div>

        {{-- STATE 3: COMPLETED — Editorial Previewer + SEO Checklist --}}
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Left 8 Columns: Markdown Previewer --}}
                <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between gap-3">
                        <div class="inline-flex items-center gap-1">
                            <button type="button"
                                    @click="rawMode = false"
                                    :class="!rawMode ? 'bg-white text-slate-900 border-slate-200' : 'text-slate-500 hover:text-slate-800 border-transparent'"
                                    class="px-3 py-1 rounded-md text-xs font-medium border transition cursor-pointer">
                                Rendered Preview
                            </button>
                            <button type="button"
                                    @click="rawMode = true"
                                    :class="rawMode ? 'bg-white text-slate-900 border-slate-200' : 'text-slate-500 hover:text-slate-800 border-transparent'"
                                    class="px-3 py-1 rounded-md text-xs font-medium border transition cursor-pointer">
                                Raw Markdown
                            </button>
                        </div>

                        <span class="text-[11px] font-mono text-slate-400">/blog/{{ $article->slug }}</span>
                    </div>

                    <div class="p-6 sm:p-9">
                        <div x-show="!rawMode" class="editorial-prose max-w-none">
                            {!! $renderedHtml !!}
                        </div>

                        <div x-show="rawMode" x-cloak>
                            <pre class="rounded-lg bg-slate-50 border border-slate-200 p-4 text-xs font-mono text-slate-800 whitespace-pre-wrap leading-relaxed">{{ $article->content_markdown }}</pre>
                        </div>
                    </div>
                </div>

                {{-- Right 4 Columns: SEO Metadata Checklist & Outline --}}
                <div class="lg:col-span-4 space-y-4">
                    {{-- SEO Metadata Checklist Card --}}
                    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">SEO Metadata Checklist</h2>
                            <span class="text-xs font-semibold text-slate-900 tabular-nums">{{ $checklistPassed }}/{{ $checklistTotal }} Passed</span>
                        </div>

                        {{-- Search Snippet Preview --}}
                        <div class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 space-y-1">
                            <p class="text-[11px] text-slate-400 font-mono truncate">yourdomain.com/blog/{{ $article->slug }}</p>
                            <p class="text-xs font-semibold text-indigo-700 leading-snug">{{ $article->title }}</p>
                            <p class="text-[11px] text-slate-600 leading-relaxed">{{ $article->meta_description }}</p>
                        </div>

                        {{-- Checklist Rows --}}
                        <div class="divide-y divide-slate-100">
                            @foreach ($checklist as $check)
                                <div class="py-2.5 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-medium text-slate-800">{{ $check['label'] }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">{{ $check['detail'] }}</p>
                                    </div>
                                    @if ($check['passed'])
                                        <span class="shrink-0 mt-0.5 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Pass
                                        </span>
                                    @else
                                        <span class="shrink-0 mt-0.5 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                                            Review
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Structured H2 / H3 Outline --}}
                    @if (is_array($article->outline) && count($article->outline) > 0)
                        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                            <h2 class="text-xs font-medium uppercase tracking-wider text-slate-500">Article Outline</h2>
                            <ol class="space-y-2.5 text-xs">
                                @foreach ($article->outline as $index => $section)
                                    <li>
                                        <p class="font-medium text-slate-800">
                                            <span class="text-slate-400 tabular-nums mr-1">{{ $index + 1 }}.</span>
                                            {{ $section['h2'] ?? '' }}
                                        </p>
                                        @if (! empty($section['h3']) && is_array($section['h3']))
                                            <ul class="mt-1 pl-4 space-y-1 border-l border-slate-200 text-[11px] text-slate-500">
                                                @foreach ($section['h3'] as $sub)
                                                    <li>{{ $sub }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif

                    {{-- Article Controls --}}
                    <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between text-xs">
                        <form method="POST" action="{{ route('articles.retry', $article) }}">
                            @csrf
                            <button type="submit" class="font-medium text-slate-600 hover:text-slate-900 cursor-pointer">
                                Regenerate
                            </button>
                        </form>
                        <form method="POST" action="{{ route('articles.destroy', $article) }}" onsubmit="return confirm('Delete this article permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-medium text-slate-400 hover:text-red-600 cursor-pointer">
                                Delete article
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    function articleWorkspace(config) {
        return {
            status: config.initialStatus,
            rawMode: false,
            copied: false,
            pollCount: 0,
            pollTimer: null,

            initPolling() {
                if (this.status !== 'pending' && this.status !== 'processing') return;

                this.pollTimer = setInterval(async () => {
                    this.pollCount++;
                    try {
                        const res = await fetch(config.statusUrl, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.status = data.status;

                        if (data.status === 'completed' || data.status === 'failed') {
                            clearInterval(this.pollTimer);
                            window.location.reload();
                        }
                    } catch (_) {}
                }, 3000);
            },

            copyMarkdown() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(config.rawMarkdown).then(() => {
                        this.copied = true;
                        setTimeout(() => { this.copied = false; }, 2000);
                    });
                }
            }
        };
    }
</script>
@endpush
