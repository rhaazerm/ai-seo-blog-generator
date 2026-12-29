<?php

namespace Tests\Feature;

use App\Jobs\GenerateSeoArticleJob;
use App\Models\Article;
use App\Models\User;
use App\Services\SeoArticleService;
use Database\Seeders\DemoArticleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SeoBlogGeneratorFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_click_demo_login_seeds_articles_and_loads_dashboard(): void
    {
        $response = $this->post(route('demo.login'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('SEO Article Studio');
        $dashboard->assertSee('Laravel database queue architecture for SaaS');
    }

    public function test_submitting_keyword_creates_pending_article_and_dispatches_job(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('articles.store'), [
            'target_keyword' => 'Laravel zero downtime deployment guide',
            'tone' => 'Technical & Developer-Focused',
        ]);

        $article = Article::where('user_id', $user->id)->firstOrFail();
        $response->assertRedirect(route('articles.show', $article));
        $this->assertSame(Article::STATUS_PENDING, $article->status);

        Queue::assertPushed(GenerateSeoArticleJob::class, function (GenerateSeoArticleJob $job) use ($article) {
            return $job->articleId === $article->id;
        });

        // Status polling endpoint returns pending JSON cleanly
        $this->actingAs($user)
            ->getJson(route('articles.status', $article))
            ->assertOk()
            ->assertJsonPath('id', $article->id)
            ->assertJsonPath('status', 'pending');
    }

    public function test_generate_seo_article_job_calls_gemini_and_completes_article(): void
    {
        $user = User::factory()->create();

        config([
            'services.gemini.key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        $longBody = "# Laravel Zero Downtime Deployment Guide\n\n## Why Zero Downtime Matters\n\n"
            .str_repeat('Reliable deployment pipelines protect active user sessions and database transactions across releases. ', 95);

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'title' => 'Laravel Zero Downtime Deployment Guide (2026)',
                                'slug' => 'laravel-zero-downtime-deployment-guide',
                                'meta_description' => 'Learn how to ship Laravel zero downtime deployment pipelines with atomic symlinks, queue restarts, and safe migrations.',
                                'outline' => [
                                    ['h2' => 'Why Zero Downtime Matters', 'h3' => ['Atomic Releases', 'Queue Restarts']],
                                    ['h2' => 'Safe Database Migrations', 'h3' => ['Expand and Contract']],
                                    ['h2' => 'CI/CD Pipeline Setup', 'h3' => ['GitHub Actions']],
                                    ['h2' => 'Monitoring After Deploy', 'h3' => ['Health Checks']],
                                ],
                                'content_markdown' => $longBody,
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $article = Article::create([
            'user_id' => $user->id,
            'target_keyword' => 'Laravel zero downtime deployment guide',
            'tone' => 'Technical & Developer-Focused',
            'status' => Article::STATUS_PENDING,
        ]);

        (new GenerateSeoArticleJob($article->id))->handle(app(SeoArticleService::class));

        $article->refresh();
        $this->assertSame(Article::STATUS_COMPLETED, $article->status);
        $this->assertSame('Laravel Zero Downtime Deployment Guide (2026)', $article->title);
        $this->assertSame('laravel-zero-downtime-deployment-guide', $article->slug);
        $this->assertGreaterThan(1000, $article->word_count);

        $showResponse = $this->actingAs($user)->get(route('articles.show', $article));
        $showResponse->assertOk();
        $showResponse->assertSee('SEO Metadata Checklist');
        $showResponse->assertSee('Download .md');
        $showResponse->assertSee('Download .html');
    }

    public function test_job_records_failed_status_and_error_message_on_api_failure(): void
    {
        $user = User::factory()->create();

        config([
            'services.gemini.key' => 'invalid-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'API key not valid.'],
            ], 403),
        ]);

        $article = Article::create([
            'user_id' => $user->id,
            'target_keyword' => 'SaaS pricing strategy',
            'tone' => 'Professional & Authoritative',
            'status' => Article::STATUS_PENDING,
        ]);

        (new GenerateSeoArticleJob($article->id))->handle(app(SeoArticleService::class));

        $article->refresh();
        $this->assertSame(Article::STATUS_FAILED, $article->status);
        $this->assertStringContainsString('authentication failed', strtolower((string) $article->error_message));
    }

    public function test_markdown_and_html_exports_stream_clean_files(): void
    {
        $this->seed(DemoArticleSeeder::class);
        $demoUser = User::where('email', DemoArticleSeeder::DEMO_EMAIL)->firstOrFail();
        $article = $demoUser->articles()->firstOrFail();

        $mdResponse = $this->actingAs($demoUser)->get(route('articles.export.md', $article));
        $mdResponse->assertOk();
        $mdResponse->assertHeader('content-type', 'text/markdown; charset=UTF-8');
        $this->assertStringContainsString('target_keyword:', $mdResponse->streamedContent());

        $htmlResponse = $this->actingAs($demoUser)->get(route('articles.export.html', $article));
        $htmlResponse->assertOk();
        $htmlResponse->assertHeader('content-type', 'text/html; charset=UTF-8');
        $htmlContent = $htmlResponse->streamedContent();
        $this->assertStringContainsString('<!DOCTYPE html>', $htmlContent);
        $this->assertStringContainsString('<meta name="description"', $htmlContent);
    }

    public function test_user_cannot_access_another_users_article(): void
    {
        $this->seed(DemoArticleSeeder::class);
        $demoUser = User::where('email', DemoArticleSeeder::DEMO_EMAIL)->firstOrFail();
        $otherUser = User::factory()->create();
        $article = $demoUser->articles()->firstOrFail();

        $this->actingAs($otherUser)->get(route('articles.show', $article))->assertForbidden();
        $this->actingAs($otherUser)->getJson(route('articles.status', $article))->assertForbidden();
        $this->actingAs($otherUser)->get(route('articles.export.md', $article))->assertForbidden();
        $this->actingAs($otherUser)->delete(route('articles.destroy', $article))->assertForbidden();
    }
}
