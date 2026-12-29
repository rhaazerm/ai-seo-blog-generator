<?php

namespace App\Services;

use App\Exceptions\SeoGenerationException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SeoArticleService
{
    /**
     * Generate a long-form (1,000+ word) SEO blog article with title, slug,
     * meta description, and H2/H3 outline via Google Gemini API.
     *
     * @return array{
     *     title: string,
     *     slug: string,
     *     meta_description: string,
     *     outline: array<int, array{h2: string, h3: array<int, string>}>,
     *     content_markdown: string,
     *     mode: string
     * }
     */
    public function generate(string $targetKeyword, string $tone, bool $allowPresetFallback = false): array
    {
        $apiKey = trim((string) config('services.gemini.key'));

        if ($apiKey === '') {
            if ($allowPresetFallback) {
                return $this->buildDemoArticle($targetKeyword, $tone);
            }

            throw new SeoGenerationException(
                'Gemini API key is not configured. Please add GEMINI_API_KEY to your .env file to generate custom SEO articles, or try one of the built-in sample keyword presets.'
            );
        }

        $rawModel = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $model = str_starts_with($rawModel, 'models/') ? substr($rawModel, 7) : $rawModel;
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        $prompt = $this->buildPrompt($targetKeyword, $tone);

        try {
            $response = Http::timeout(120)
                ->acceptJson()
                ->withQueryParameters(['key' => $apiKey])
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.55,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (Throwable $e) {
            Log::error('Gemini SEO Article HTTP connection error', ['message' => $e->getMessage()]);
            throw new SeoGenerationException('Unable to reach the Gemini API. Please check your internet connection and retry.');
        }

        if ($response->failed()) {
            $status = $response->status();
            $apiError = $response->json('error.message') ?? 'Unexpected API error';
            Log::error('Gemini SEO Article non-2xx response', [
                'status' => $status,
                'error' => $apiError,
            ]);

            if ($status === 401 || $status === 403) {
                throw new SeoGenerationException('Gemini API authentication failed. Please verify your GEMINI_API_KEY in .env.');
            }

            if ($status === 429) {
                throw new SeoGenerationException('Gemini API rate limit exceeded. Please wait a moment and click Retry.');
            }

            throw new SeoGenerationException("Gemini API error ({$status}): {$apiError}");
        }

        $rawPayload = $response->json();
        $rawText = data_get($rawPayload, 'candidates.0.content.parts.0.text');

        if (! is_string($rawText) || trim($rawText) === '') {
            Log::warning('Gemini API returned empty text for SEO article', ['response' => $rawPayload]);
            throw new SeoGenerationException('The AI returned an empty response. Please retry generation.');
        }

        $decoded = $this->decodeJsonSafely($rawText);
        if (! is_array($decoded)) {
            Log::warning('Failed to parse Gemini JSON output for SEO article', ['raw_text' => substr($rawText, 0, 1000)]);
            throw new SeoGenerationException('The AI returned an unreadable JSON structure. Please retry generation.');
        }

        return $this->normalizeOutput($decoded, $targetKeyword, 'gemini_live');
    }

    protected function buildPrompt(string $targetKeyword, string $tone): string
    {
        return <<<PROMPT
You are a Senior Technical SEO Strategist and B2B SaaS Content Editor writing for an international US/European audience.

Generate a comprehensive, search-engine-optimized long-form blog article targeting the keyword and editorial tone below.
Return ONLY a single valid JSON object matching this exact schema:

{
  "title": "Compelling SEO title (50-62 characters, naturally including the target keyword)",
  "slug": "clean-lowercase-hyphenated-url-slug",
  "meta_description": "High-CTR meta description (140-160 characters, naturally including the target keyword)",
  "outline": [
    {
      "h2": "Main Section Heading",
      "h3": ["Subheading 1", "Subheading 2"]
    }
  ],
  "content_markdown": "# Title\n\nFull 1,100+ word Markdown article following the exact H2 and H3 outline, with concrete examples, bullet lists, practical frameworks, and a short FAQ section at the end."
}

Strict requirements:
- Output ONLY raw JSON without markdown code fences or extra commentary.
- The "content_markdown" MUST be at least 1,050 words of substantive, non-fluffy, actionable English prose.
- Include at least 5 H2 sections and nested H3 subheadings matching the "outline" array.
- Include the exact target keyword naturally in the title, meta_description, opening paragraph, and at least one H2 heading.
- Format cleanly in GitHub-Flavored Markdown (headings, bullet lists, numbered checklists, bold key takeaways, blockquotes where helpful).
- Tone: {$tone}
- Target Keyword: {$targetKeyword}
PROMPT;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeJsonSafely(string $text): ?array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\s*```$/', '', $clean) ?? $clean;
        }

        $decoded = json_decode(trim($clean), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $clean, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     title: string,
     *     slug: string,
     *     meta_description: string,
     *     outline: array<int, array{h2: string, h3: array<int, string>}>,
     *     content_markdown: string,
     *     mode: string
     * }
     */
    protected function normalizeOutput(array $data, string $targetKeyword, string $mode): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = Str::title($targetKeyword).': Complete Implementation Guide';
        }

        $rawSlug = trim((string) ($data['slug'] ?? ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $title);
        if ($slug === '') {
            $slug = Str::slug($targetKeyword) ?: 'seo-article-'.time();
        }

        $meta = trim((string) ($data['meta_description'] ?? ''));
        if ($meta === '') {
            $meta = "Learn practical strategies for {$targetKeyword} with clear frameworks, benchmarks, and actionable implementation steps.";
        }

        $rawOutline = is_array($data['outline'] ?? null) ? $data['outline'] : [];
        $outline = [];
        foreach ($rawOutline as $section) {
            if (! is_array($section)) {
                continue;
            }
            $h2 = trim((string) ($section['h2'] ?? ''));
            if ($h2 === '') {
                continue;
            }
            $h3List = [];
            if (is_array($section['h3'] ?? null)) {
                foreach ($section['h3'] as $sub) {
                    if (is_string($sub) && trim($sub) !== '') {
                        $h3List[] = trim($sub);
                    }
                }
            }
            $outline[] = [
                'h2' => $h2,
                'h3' => $h3List,
            ];
        }

        $markdown = trim((string) ($data['content_markdown'] ?? ''));
        if ($markdown === '') {
            throw new SeoGenerationException('The AI returned an empty article body. Please retry generation.');
        }

        if (empty($outline)) {
            $outline = $this->extractOutlineFromMarkdown($markdown);
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'meta_description' => $meta,
            'outline' => $outline,
            'content_markdown' => $markdown,
            'mode' => $mode,
        ];
    }

    /**
     * Fallback outline parser when a model omits the outline array.
     *
     * @return array<int, array{h2: string, h3: array<int, string>}>
     */
    protected function extractOutlineFromMarkdown(string $markdown): array
    {
        $outline = [];
        $currentIndex = -1;

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (preg_match('/^##\s+(.+)$/', trim($line), $m)) {
                $outline[] = ['h2' => trim($m[1]), 'h3' => []];
                $currentIndex = count($outline) - 1;
            } elseif (preg_match('/^###\s+(.+)$/', trim($line), $m) && $currentIndex >= 0) {
                $outline[$currentIndex]['h3'][] = trim($m[1]);
            }
        }

        return $outline;
    }

    /**
     * Transparent 1,100+ word demo article generated when GEMINI_API_KEY is not yet configured
     * and the user selects a built-in sample keyword preset.
     *
     * @return array{
     *     title: string,
     *     slug: string,
     *     meta_description: string,
     *     outline: array<int, array{h2: string, h3: array<int, string>}>,
     *     content_markdown: string,
     *     mode: string
     * }
     */
    protected function buildDemoArticle(string $targetKeyword, string $tone): array
    {
        $titleKeyword = Str::title($targetKeyword);
        $title = "{$titleKeyword}: Practical Guide for Modern Teams";
        if (mb_strlen($title) > 64) {
            $title = Str::limit($titleKeyword, 46, '').' — Field Guide';
        }
        $slug = Str::slug($targetKeyword);
        $meta = "Master {$targetKeyword} with a proven implementation blueprint, operational metrics, and production checklists built for scaling teams.";

        $outline = [
            [
                'h2' => "Why {$titleKeyword} Matters in Production Today",
                'h3' => ['The Hidden Cost of Manual Bottlenecks', 'Measuring Operational Readiness'],
            ],
            [
                'h2' => 'Core Architecture and Design Principles',
                'h3' => ['Designing for Idempotency and Predictable Failure', 'Separating Orchestration from Business Logic'],
            ],
            [
                'h2' => 'Step-by-Step Implementation Blueprint',
                'h3' => ['Phase 1: Foundation and Data Contracts', 'Phase 2: Reliability, Queues, and Observability', 'Phase 3: Rollout and Stakeholder Alignment'],
            ],
            [
                'h2' => 'Common Pitfalls and How High-Performing Teams Avoid Them',
                'h3' => ['Over-Engineering Before Validating Throughput', 'Neglecting Structured Error Recovery'],
            ],
            [
                'h2' => 'Key Metrics, Benchmarks, and Continuous Optimization',
                'h3' => ['Weekly Health Indicators to Track', 'Building Feedback Loops Into Every Sprint'],
            ],
            [
                'h2' => 'Frequently Asked Questions',
                'h3' => ['How quickly can a lean team implement this workflow?', 'What tooling is required to get started?'],
            ],
        ];

        $markdown = <<<MD
# {$title}

Modern software and operations teams rarely fail because they lack ambition—they slow down because critical workflows remain fragile, undocumented, or tightly coupled to synchronous user requests. Adopting a disciplined approach to **{$targetKeyword}** gives growing companies a repeatable advantage: predictable execution times, transparent audit trails, and lower cognitive overhead for every contributor involved.

Written in a **{$tone}** voice, this guide breaks down how international SaaS teams design, deploy, and measure {$targetKeyword} from day one without over-investing in unnecessary complexity.

> **Key Takeaway:** Teams that treat {$targetKeyword} as a structured product capability—with explicit data contracts, measurable SLAs, and clean failure recovery—consistently ship faster and maintain higher customer trust than teams relying on ad-hoc scripts.

## Why {$titleKeyword} Matters in Production Today

When an organization scales from its first ten customers to several thousand, informal habits stop working. Tasks that used to take two seconds begin timing out, edge cases accumulate silently, and operators spend hours reconstructing what went wrong instead of advancing the roadmap.

### The Hidden Cost of Manual Bottlenecks

Manual handoffs create three compounding risks across distributed US and European teams:

- **Inconsistent quality across time zones:** Without clear templates and deterministic validation rules, output quality fluctuates depending on who owns a ticket.
- **Slower response times under load:** Synchronous workflows force end users to wait on slow external APIs, third-party webhooks, or heavy computation.
- **Poor visibility for leadership:** When status lives inside scattered spreadsheets or Slack threads rather than a structured database ledger, nobody can accurately measure cycle time or failure rates.

### Measuring Operational Readiness

Before writing new code or rewriting internal playbooks, audit your current baseline across four dimensions: median completion time, failure rate per 1,000 runs, manual intervention minutes per week, and time-to-recovery when an upstream dependency returns an error. Capturing these four baselines turns subjective frustration into concrete engineering priorities.

## Core Architecture and Design Principles

Resilient systems share a small set of boring, battle-tested architectural patterns. Regardless of your exact stack, grounding **{$targetKeyword}** in clean boundaries makes future iteration effortless.

### Designing for Idempotency and Predictable Failure

Every automated step should tolerate retries safely. Wrap multi-table state changes inside database transactions so partial writes never leave records in an ambiguous intermediate state. Track explicit lifecycle states—such as `pending`, `processing`, `completed`, and `failed`—alongside a clear, user-readable error column whenever an exception occurs.

1. **Validate inputs at the edge:** Reject malformed payloads immediately with explicit field-level messages before dispatching downstream work.
2. **Isolate external API calls in dedicated services:** Keep HTTP transport, timeouts, authentication headers, and JSON schema normalization inside a single testable service class rather than scattering calls across controllers.
3. **Log structured context without leaking secrets:** Capture status codes, durations, and entity identifiers while stripping bearer tokens and private API keys from log payloads.

### Separating Orchestration from Business Logic

Controllers should remain thin coordinators: authorize the request, validate input, persist the initial record, dispatch background execution, and return a clean response immediately. Pushing long-running execution into background jobs decouples user-facing latency from third-party API response times and keeps web worker pools healthy even during traffic spikes.

## Step-by-Step Implementation Blueprint

Rolling out **{$targetKeyword}** succeeds best in three focused, verifiable increments rather than a single high-risk rewrite.

### Phase 1: Foundation and Data Contracts

Start by defining a crisp relational schema with sensible indexes on user ownership, lifecycle status, and timestamps. Establish strict JSON contracts for every automated transformation step so downstream consumers—whether web views, mobile clients, or CSV/HTML exporters—never have to guess field names or data types.

- Document required fields, maximum lengths, and fallback defaults in one canonical location.
- Seed realistic sample records so designers, QA engineers, and stakeholders can inspect complete end-to-end states in seconds.
- Verify authorization rules early so cross-tenant data access is impossible by construction.

### Phase 2: Reliability, Queues, and Observability

Once the data model is solid, wire up asynchronous background processing and real-time client status polling. A lightweight three-second polling loop gives users immediate clarity on progress while keeping server overhead minimal and infrastructure simple—no complex WebSocket clusters required until scale truly demands it.

- Configure sensible job retry counts (`tries = 2` or `3`) and explicit execution timeouts (`timeout = 120s+`) to prevent stuck workers.
- Surface actionable retry controls in the interface whenever an upstream rate limit or transient timeout occurs.
- Write automated feature tests with mocked HTTP responses (`Http::fake()`) to verify both the happy path and graceful failure handling on every commit.

### Phase 3: Rollout and Stakeholder Alignment

Ship behind a straightforward, uncluttered user experience. Present structured checklists, clear typography, and one-click export formats (such as Markdown, HTML, or CSV) so operators can immediately move outputs into their existing CMS, CRM, or accounting tools without manual reformatting.

## Common Pitfalls and How High-Performing Teams Avoid Them

Even experienced engineering groups occasionally stumble when introducing automation around {$targetKeyword}. Watching out for two classic traps saves weeks of rework.

### Over-Engineering Before Validating Throughput

Many teams prematurely introduce distributed message brokers, Kubernetes operators, and multi-service event buses when a single relational database queue and clean service layer easily handle tens of thousands of jobs per day. Start with the simplest reliable architecture that meets your service-level objectives, and upgrade individual components only when real production metrics justify the added operational surface area.

### Neglecting Structured Error Recovery

A silent failure is far worse than a visible one. Always record the exact reason a background task failed, transition the record cleanly out of `processing`, and provide a one-click retry mechanism. Users forgive occasional upstream hiccups when the application communicates clearly and recovers cleanly.

## Key Metrics, Benchmarks, and Continuous Optimization

Shipping version one is only the start. High-performing SaaS teams review operational telemetry every week to tighten quality and reduce unit costs.

### Weekly Health Indicators to Track

- **Completion Rate (%):** Percentage of initiated runs reaching `completed` without manual intervention (target: >98%).
- **P95 End-to-End Duration:** Total elapsed time from user submission to final persisted output.
- **Quality Checklist Pass Rate:** Proportion of generated outputs meeting structural standards (length, formatting, keyword placement, and schema completeness).
- **Cost per Completed Output:** Average API and compute cost per successful run, tracked against customer plan tiers.

### Building Feedback Loops Into Every Sprint

Review failed jobs and edge-case outputs during weekly engineering triage. Small adjustments to validation rules, prompt constraints, or timeout budgets frequently yield dramatic improvements in consistency without requiring major architectural changes.

## Frequently Asked Questions

### How quickly can a lean team implement this workflow?

With a clear relational schema, isolated service layer, and database-backed queue worker, a single senior full-stack engineer can deliver a production-ready first version of **{$targetKeyword}** within one to two focused sprints—complete with automated feature tests and clean export pipelines.

### What tooling is required to get started?

You do not need an expensive enterprise toolchain. A standard relational database (MySQL 8 or PostgreSQL), a modern web framework with built-in background queues, structured HTTP clients, and automated feature testing provide everything required to operate reliably at startup and mid-market scale.
MD;

        return [
            'title' => $title,
            'slug' => $slug,
            'meta_description' => $meta,
            'outline' => $outline,
            'content_markdown' => $markdown,
            'mode' => 'demo_fallback',
        ];
    }
}
