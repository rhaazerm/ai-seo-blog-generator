# RankDraft — AI Automated SEO Blog Generator Micro-SaaS

**RankDraft** is a standalone, production-grade Laravel 12 Micro-SaaS application that asynchronously generates structured, **1,000+ word SEO blog articles** using **Laravel Queues (`database` driver)** and **Google Gemini (`gemini-3.5-flash-lite`)**. Users submit a target keyword and editorial tone, monitor live generation progress via 3-second Alpine.js polling, verify SEO metadata against an automated checklist, and export publish-ready `.md` or `.html` files.

---

## Key Features

- **Asynchronous Queue Pipeline (`app/Jobs/GenerateSeoArticleJob.php`):**
  - Uses Laravel's `database` queue driver so long-form AI generation never blocks web requests.
  - Transitions articles cleanly across `pending` -> `processing` -> `completed` (or `failed` with a clear `error_message` and one-click Retry button).
  - Persists article metadata, H2/H3 outline, and Markdown content atomically inside `DB::transaction()`.
- **Structured SEO Generation Service (`app/Services/SeoArticleService.php`):**
  - Calls Google Gemini (`gemini-3.5-flash-lite`, configurable via `GEMINI_MODEL`) using Laravel's `Http` facade with `responseMimeType: application/json`.
  - Generates an optimized SEO `title`, clean URL `slug`, high-CTR `meta_description`, structured H2/H3 `outline` JSON, and 1,000+ word `content_markdown`.
  - Includes clean error handling (`SeoGenerationException`) and transparent sample preset fallback when `GEMINI_API_KEY` is not yet configured.
- **Real-Time Alpine.js Status Polling (Every 3 Seconds):**
  - Polls `GET /articles/{article}/status` every 3 seconds until status becomes `completed` or `failed`, updating progress steps live and reloading automatically when ready.
- **Editorial Previewer, SEO Metadata Checklist & Exports:**
  - Safe GitHub-Flavored Markdown preview (`league/commonmark`) alongside a Raw Markdown toggle and one-click Copy button.
  - **SEO Metadata Checklist Card:** Live SERP snippet preview + automated checks for title length, keyword presence, meta description length, 1,000+ word depth, H2/H3 hierarchy, and clean URL slug.
  - **Download `.md`** (includes YAML frontmatter) & **Download `.html`** (self-contained styled HTML5 page with `<title>` and `<meta name="description">`).
- **Minimalist Stripe/Linear-Inspired UI:**
  - Crisp `#F8FAFC` / `#FFFFFF` surfaces, `1px` `border-slate-200` borders, `Inter` typography with `tabular-nums`, and sample keyword presets.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | Laravel 12 (PHP 8.2 / 8.3+), MySQL 8, Laravel Queues (`database` driver) |
| **AI Engine** | Google Gemini API (`gemini-3.5-flash-lite`, configurable via `GEMINI_MODEL`) via Laravel `Http` facade |
| **Markdown & Export** | `league/commonmark` (GFM rendering), streamed `.md` & standalone `.html` downloads |
| **Frontend** | Blade, Tailwind CSS v4, Alpine.js (3s real-time polling), Vite 6 |
| **Testing** | PHPUnit 11 (SQLite in-memory tests with `Queue::fake()` & `Http::fake()`) |

---

## Architecture Flow

```text
┌────────────────────────────────────┐     ┌────────────────────────────────────────┐
│  Keyword & Tone Submission Form    │────▶│  ArticleController@store               │
│  (+ 3 Sample Keyword Presets)      │     │  • Inserts `articles` (status=pending) │
└────────────────────────────────────┘     │  • Dispatches GenerateSeoArticleJob    │
                                           └───────────────────┬────────────────────┘
                                                               │
                                                               ▼
┌────────────────────────────────────┐     ┌────────────────────────────────────────┐
│  Alpine.js 3-Second Polling Loop   │◀───▶│  Laravel Queue Worker (`database`)     │
│  GET /articles/{id}/status         │     │  • Sets status = `processing`          │
│  Auto-reloads on completed/failed  │     │  • Calls SeoArticleService (Gemini)    │
└────────────────────────────────────┘     │  • DB::transaction() -> `completed`    │
                                           └───────────────────┬────────────────────┘
                                                               │
                                                               ▼
                                           ┌────────────────────────────────────────┐
                                           │  Editorial Preview & Export Workspace  │
                                           │  • Rendered Markdown + SEO Checklist   │
                                           │  • Download .md / Download .html       │
                                           └────────────────────────────────────────┘
```

---

## Local Installation Steps

### Prerequisites
- PHP 8.2+ (PHP 8.3+ recommended) with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ (Laragon, Herd, or Docker)

### Setup Instructions

1. **Enter the project directory and install dependencies:**
   ```bash
   cd ai-seo-blog-generator
   composer install
   npm install
   ```

2. **Configure `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL and Gemini settings:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_ai_seo_blog
   DB_USERNAME=root
   DB_PASSWORD=

   QUEUE_CONNECTION=database

   GEMINI_API_KEY=your_google_gemini_api_key_here
   GEMINI_MODEL=gemini-3.5-flash-lite
   ```

3. **Create the MySQL database (`db_ai_seo_blog`) and run migrations with seeders:**
   ```bash
   php artisan migrate --seed
   ```

4. **Build frontend assets and run the web server + queue worker (in two terminals):**
   ```bash
   npm run build

   # Terminal 1: Web server
   php artisan serve

   # Terminal 2: Background queue worker
   php artisan queue:work --tries=2 --timeout=150
   ```
   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

---

## One-Click Demo Login Info

Click **"One-Click Demo Login"** on `/login` to sign in with 3 pre-seeded, 1,050+ word SEO articles ready to preview and export.

- **Email:** `demo@rankdraft.ai`
- **Password:** `password`

> **Tip:** Make sure `php artisan queue:work` is running in a second terminal when submitting new keywords so queued database jobs transition from `pending` -> `processing` -> `completed` automatically while Alpine.js polls every 3 seconds.

---

## Running Automated Tests

```bash
php artisan test
```
