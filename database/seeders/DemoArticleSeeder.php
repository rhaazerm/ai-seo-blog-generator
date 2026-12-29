<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use App\Services\SeoArticleService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DemoArticleSeeder extends Seeder
{
    public const DEMO_EMAIL = 'demo@rankdraft.ai';

    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $demoUser = User::updateOrCreate(
            ['email' => self::DEMO_EMAIL],
            [
                'name' => 'Elena Vance',
                'password' => Hash::make(self::DEMO_PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        if ($demoUser->articles()->count() > 0) {
            return;
        }

        // Reuse SeoArticleService's rich 1,100+ word structured demo builder with key temporarily cleared
        $previousKey = config('services.gemini.key');
        config(['services.gemini.key' => '']);

        $service = app(SeoArticleService::class);
        $now = Carbon::now();

        $seeds = [
            [
                'target_keyword' => 'Laravel database queue architecture for SaaS',
                'tone' => 'Technical & Developer-Focused',
                'days_ago' => 1,
            ],
            [
                'target_keyword' => 'B2B SaaS customer onboarding checklist',
                'tone' => 'Professional & Authoritative',
                'days_ago' => 4,
            ],
            [
                'target_keyword' => 'AI receipt scanning for remote finance teams',
                'tone' => 'Executive Thought Leadership',
                'days_ago' => 9,
            ],
        ];

        foreach ($seeds as $seed) {
            $generated = $service->generate($seed['target_keyword'], $seed['tone'], true);
            $timestamp = $now->copy()->subDays($seed['days_ago']);

            Article::create([
                'user_id' => $demoUser->id,
                'target_keyword' => $seed['target_keyword'],
                'tone' => $seed['tone'],
                'title' => $generated['title'],
                'slug' => $generated['slug'],
                'meta_description' => $generated['meta_description'],
                'outline' => $generated['outline'],
                'content_markdown' => $generated['content_markdown'],
                'status' => Article::STATUS_COMPLETED,
                'error_message' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        }

        config(['services.gemini.key' => $previousKey]);
    }
}
