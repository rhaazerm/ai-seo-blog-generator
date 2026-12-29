<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArticleRequest;
use App\Jobs\GenerateSeoArticleJob;
use App\Models\Article;
use App\Services\SeoPresetCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Article::query()->where('user_id', $user->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('target_keyword', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('tone', 'like', "%{$search}%");
            });
        }

        if (in_array($statusFilter, [
            Article::STATUS_PENDING,
            Article::STATUS_PROCESSING,
            Article::STATUS_COMPLETED,
            Article::STATUS_FAILED,
        ], true)) {
            $query->where('status', $statusFilter);
        }

        $articles = $query->latest()->paginate(10)->withQueryString();

        $allUserArticles = Article::where('user_id', $user->id)->get(['id', 'status', 'content_markdown']);
        $totalCount = $allUserArticles->count();
        $completedArticles = $allUserArticles->where('status', Article::STATUS_COMPLETED);
        $completedCount = $completedArticles->count();
        $inProgressCount = $allUserArticles->whereIn('status', [Article::STATUS_PENDING, Article::STATUS_PROCESSING])->count();

        $avgWordCount = $completedCount > 0
            ? (int) round($completedArticles->avg(fn (Article $a) => $a->word_count))
            : 0;

        $activePollingIds = $articles->getCollection()
            ->filter(fn (Article $a) => $a->isInProgress())
            ->pluck('id')
            ->values()
            ->all();

        return view('dashboard', [
            'articles' => $articles,
            'tones' => SeoPresetCatalog::tones(),
            'presets' => SeoPresetCatalog::presets(),
            'hasGeminiKey' => ! empty(config('services.gemini.key')),
            'geminiModel' => (string) config('services.gemini.model', 'gemini-3.5-flash-lite'),
            'queueConnection' => (string) config('queue.default', 'database'),
            'stats' => [
                'total_count' => $totalCount,
                'completed_count' => $completedCount,
                'in_progress_count' => $inProgressCount,
                'avg_word_count' => $avgWordCount,
            ],
            'activePollingIds' => $activePollingIds,
            'filters' => [
                'search' => $search,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $usePresetFallback = $request->boolean('use_preset_fallback');

        $article = DB::transaction(function () use ($request, $validated) {
            return Article::create([
                'user_id' => $request->user()->id,
                'target_keyword' => trim((string) $validated['target_keyword']),
                'tone' => $validated['tone'],
                'status' => Article::STATUS_PENDING,
            ]);
        });

        GenerateSeoArticleJob::dispatch($article->id, $usePresetFallback);

        return redirect()
            ->route('articles.show', $article)
            ->with('status', 'Article queued for background generation. Live status polling is active.');
    }

    public function show(Request $request, Article $article): View
    {
        abort_unless($article->user_id === $request->user()->id, 403);

        $checklist = $article->status === Article::STATUS_COMPLETED
            ? $article->seoChecklist()
            : [];

        $passedCount = collect($checklist)->where('passed', true)->count();

        return view('articles.show', [
            'article' => $article,
            'renderedHtml' => $article->renderContentHtml(),
            'checklist' => $checklist,
            'checklistPassed' => $passedCount,
            'checklistTotal' => count($checklist),
            'geminiModel' => (string) config('services.gemini.model', 'gemini-3.5-flash-lite'),
            'queueConnection' => (string) config('queue.default', 'database'),
        ]);
    }

    public function status(Request $request, Article $article): JsonResponse
    {
        abort_unless($article->user_id === $request->user()->id, 403);

        return response()->json([
            'id' => $article->id,
            'status' => $article->status,
            'title' => $article->title,
            'slug' => $article->slug,
            'word_count' => $article->word_count,
            'error_message' => $article->error_message,
            'updated_at' => $article->updated_at?->toIso8601String(),
        ]);
    }

    public function retry(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->user_id === $request->user()->id, 403);

        $isPresetKeyword = collect(SeoPresetCatalog::presets())
            ->contains(fn ($p) => strtolower($p['keyword']) === strtolower($article->target_keyword));

        DB::transaction(function () use ($article) {
            $article->update([
                'status' => Article::STATUS_PENDING,
                'error_message' => null,
            ]);
        });

        GenerateSeoArticleJob::dispatch($article->id, $isPresetKeyword);

        return redirect()
            ->route('articles.show', $article)
            ->with('status', 'Re-queued article generation job.');
    }

    public function exportMarkdown(Request $request, Article $article): StreamedResponse
    {
        abort_unless($article->user_id === $request->user()->id, 403);
        abort_unless($article->status === Article::STATUS_COMPLETED && $article->content_markdown, 404);

        $filename = ($article->slug ?: Str::slug($article->target_keyword) ?: 'seo-article').'.md';

        $frontmatterTitle = str_replace('"', '\"', (string) $article->title);
        $frontmatterDesc = str_replace('"', '\"', (string) $article->meta_description);

        $payload = "---\n"
            ."title: \"{$frontmatterTitle}\"\n"
            ."slug: \"{$article->slug}\"\n"
            ."description: \"{$frontmatterDesc}\"\n"
            ."target_keyword: \"{$article->target_keyword}\"\n"
            ."tone: \"{$article->tone}\"\n"
            ."---\n\n"
            .$article->content_markdown."\n";

        return response()->streamDownload(function () use ($payload) {
            echo $payload;
        }, $filename, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }

    public function exportHtml(Request $request, Article $article): StreamedResponse
    {
        abort_unless($article->user_id === $request->user()->id, 403);
        abort_unless($article->status === Article::STATUS_COMPLETED && $article->content_markdown, 404);

        $filename = ($article->slug ?: Str::slug($article->target_keyword) ?: 'seo-article').'.html';
        $html = $article->buildStandaloneHtmlExport();

        return response()->streamDownload(function () use ($html) {
            echo $html;
        }, $filename, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        abort_unless($article->user_id === $request->user()->id, 403);

        $label = $article->title ?: $article->target_keyword;

        DB::transaction(function () use ($article) {
            $article->delete();
        });

        return redirect()
            ->route('dashboard')
            ->with('status', "Deleted article \"{$label}\".");
    }
}
