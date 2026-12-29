<?php

namespace App\Jobs;

use App\Exceptions\SeoGenerationException;
use App\Models\Article;
use App\Services\SeoArticleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateSeoArticleJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 150;

    public function __construct(
        public readonly int $articleId,
        public readonly bool $allowPresetFallback = false
    ) {}

    public function handle(SeoArticleService $seoService): void
    {
        $article = Article::find($this->articleId);
        if (! $article) {
            return;
        }

        $article->update([
            'status' => Article::STATUS_PROCESSING,
            'error_message' => null,
        ]);

        try {
            $result = $seoService->generate(
                targetKeyword: $article->target_keyword,
                tone: $article->tone,
                allowPresetFallback: $this->allowPresetFallback
            );

            DB::transaction(function () use ($article, $result) {
                $article->update([
                    'title' => $result['title'],
                    'slug' => $result['slug'],
                    'meta_description' => $result['meta_description'],
                    'outline' => $result['outline'],
                    'content_markdown' => $result['content_markdown'],
                    'status' => Article::STATUS_COMPLETED,
                    'error_message' => null,
                ]);
            });
        } catch (SeoGenerationException $e) {
            $article->update([
                'status' => Article::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            Log::error('Unexpected failure while generating SEO article', [
                'article_id' => $article->id,
                'exception' => $e->getMessage(),
            ]);

            $article->update([
                'status' => Article::STATUS_FAILED,
                'error_message' => 'An unexpected error occurred during article generation. Please click Retry.',
            ]);
        }
    }
}
