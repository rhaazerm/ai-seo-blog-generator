@extends('layouts.app')

@section('title', 'SEO Article Studio')

@section('content')
    <div class="space-y-8"
         x-data="seoDashboard({
            initialKeyword: @js(old('target_keyword', '')),
            initialTone: @js(old('tone', $tones[0])),
            activeIds: @js($activePollingIds),
            statusUrlTemplate: @js(route('articles.status', ['article' => '__ID__']))
         })"
         x-init="startDashboardPolling()">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-slate-900">SEO Article Studio</h1>
                <p class="mt-1 text-sm text-slate-500">Generate long-form 1,000+ word blog posts asynchronously via Laravel database queues.</p>
            </div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md text-xs font-medium bg-white border border-slate-200 text-slate-600 self-start sm:self-auto">
                <span class="w-1.5 h-1.5 rounded-full {{ $hasGeminiKey ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                {{ $hasGeminiKey ? $geminiModel.' Active' : 'Preset Demo Ready' }}
            </div>
        </div>

        {{-- 3 Minimal KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">Total Articles</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ $stats['total_count'] }}
                </p>
                <p class="mt-2 text-xs text-slate-500 tabular-nums">
                    {{ $stats['completed_count'] }} completed
                    @if ($stats['in_progress_count'] > 0)
                        &middot; <span class="text-indigo-600 font-medium">{{ $stats['in_progress_count'] }} in queue</span>
                    @endif
                </p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">Average Article Depth</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ number_format($stats['avg_word_count']) }}<span class="text-sm font-normal text-slate-400 ml-1">words</span>
                </p>
                <p class="mt-2 text-xs text-slate-500">Long-form 1,000+ word SEO target</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <p class="text-xs font-medium text-slate-500">Queue Pipeline</p>
                <p class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight text-slate-900 capitalize">
                    {{ $queueConnection }}
                </p>
                <p class="mt-2 text-xs text-slate-500">Run <code class="font-mono text-slate-700">php artisan queue:work</code> locally</p>
            </div>
        </div>

        {{-- Keyword & Tone Submission Form + Sample Presets --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Generate New SEO Article</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Dispatches <code class="font-mono text-slate-700">GenerateSeoArticleJob</code> to build SEO title, meta description, H2/H3 outline, and 1,000+ word Markdown.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="rounded-lg bg-red-50/60 border border-red-200 p-3.5 text-xs text-red-700">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('articles.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                @csrf
                <input type="hidden" name="use_preset_fallback" :value="usedPreset ? 1 : 0">

                <div class="lg:col-span-6">
                    <label for="target_keyword" class="block text-xs font-medium text-slate-700 mb-1.5">Target SEO Keyword</label>
                    <input id="target_keyword"
                           name="target_keyword"
                           type="text"
                           x-model="keyword"
                           @input="usedPreset = false"
                           required
                           placeholder="e.g. Laravel database queue architecture for SaaS"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                </div>

                <div class="lg:col-span-3">
                    <label for="tone" class="block text-xs font-medium text-slate-700 mb-1.5">Editorial Tone</label>
                    <select id="tone"
                            name="tone"
                            x-model="tone"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none">
                        @foreach ($tones as $toneOption)
                            <option value="{{ $toneOption }}">{{ $toneOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium transition cursor-pointer">
                        Queue Generation
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </form>

            {{-- Sample Keyword Presets --}}
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                <span class="text-xs text-slate-500 mr-1">Sample presets:</span>
                @foreach ($presets as $preset)
                    <button type="button"
                            @click="applyPreset(@js($preset['keyword']), @js($preset['tone']))"
                            class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 transition cursor-pointer">
                        {{ $preset['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Articles Ledger --}}
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Generated Articles</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Inspect rendered Markdown, check SEO metadata quality, or export to `.md` / `.html`.</p>
                </div>

                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           placeholder="Search keyword or title..."
                           class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-600 focus:ring-1 focus:ring-indigo-600 focus:outline-none w-48">
                    <select name="status"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 bg-white focus:border-indigo-600 focus:outline-none">
                        <option value="">All statuses</option>
                        <option value="completed" @selected($filters['status'] === 'completed')>Completed</option>
                        <option value="processing" @selected($filters['status'] === 'processing')>Processing</option>
                        <option value="pending" @selected($filters['status'] === 'pending')>Pending</option>
                        <option value="failed" @selected($filters['status'] === 'failed')>Failed</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition cursor-pointer">
                        Filter
                    </button>
                    @if ($filters['search'] || $filters['status'])
                        <a href="{{ route('dashboard') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">Clear</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50/80 text-left text-[11px] font-medium uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Created</th>
                            <th class="px-5 py-3">Article &amp; Keyword</th>
                            <th class="px-5 py-3">Tone</th>
                            <th class="px-5 py-3 text-right">Words</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/70 bg-white">
                        @forelse ($articles as $article)
                            @php
                                $dotClass = match ($article->status) {
                                    'completed' => 'bg-emerald-500',
                                    'processing' => 'bg-indigo-600 animate-pulse',
                                    'pending' => 'bg-amber-500 animate-pulse',
                                    default => 'bg-red-500',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500 tabular-nums">
                                    {{ $article->created_at->format('M d, Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('articles.show', $article) }}" class="block group">
                                        <p class="text-sm font-medium text-slate-900 group-hover:text-indigo-600 transition">
                                            {{ $article->title ?: $article->target_keyword }}
                                        </p>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Keyword: <span class="text-slate-700">{{ $article->target_keyword }}</span>
                                        </p>
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-500">
                                    {{ $article->tone }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right text-xs text-slate-700 tabular-nums">
                                    {{ $article->word_count > 0 ? number_format($article->word_count) : '—' }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-xs font-medium bg-slate-50 border border-slate-200 text-slate-700 capitalize">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                        {{ $article->status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('articles.show', $article) }}"
                                           class="text-xs font-medium text-slate-700 hover:text-slate-900 px-2.5 py-1 rounded-md border border-slate-200 hover:bg-white transition">
                                            Open
                                        </a>
                                        @if ($article->status === 'completed')
                                            <a href="{{ route('articles.export.md', $article) }}"
                                               class="text-xs font-medium text-slate-500 hover:text-slate-900 px-2 py-1 rounded-md hover:bg-slate-100 transition">
                                                .md
                                            </a>
                                            <a href="{{ route('articles.export.html', $article) }}"
                                               class="text-xs font-medium text-slate-500 hover:text-slate-900 px-2 py-1 rounded-md hover:bg-slate-100 transition">
                                                .html
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="text-sm font-medium text-slate-700">No articles yet</p>
                                    <p class="text-xs text-slate-500 mt-1">Select a sample preset above or enter your own SEO keyword to queue your first article.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($articles->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 bg-white">
                    {{ $articles->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function seoDashboard(config) {
        return {
            keyword: config.initialKeyword,
            tone: config.initialTone,
            usedPreset: false,
            activeIds: config.activeIds || [],
            timer: null,

            applyPreset(keyword, tone) {
                this.keyword = keyword;
                this.tone = tone;
                this.usedPreset = true;
            },

            startDashboardPolling() {
                if (!this.activeIds.length) return;
                this.timer = setInterval(async () => {
                    for (const id of this.activeIds) {
                        try {
                            const url = config.statusUrlTemplate.replace('__ID__', id);
                            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                            if (!res.ok) continue;
                            const data = await res.json();
                            if (data.status === 'completed' || data.status === 'failed') {
                                clearInterval(this.timer);
                                window.location.reload();
                                return;
                            }
                        } catch (_) {}
                    }
                }, 3000);
            }
        };
    }
</script>
@endpush
