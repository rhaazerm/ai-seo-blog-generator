<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use League\CommonMark\GithubFlavoredMarkdownConverter;

class Article extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'target_keyword',
        'tone',
        'title',
        'slug',
        'meta_description',
        'outline',
        'content_markdown',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'outline' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isInProgress(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING], true);
    }

    public function getWordCountAttribute(): int
    {
        if (! $this->content_markdown) {
            return 0;
        }

        $plain = preg_replace('/[#*`>_~\-\[\]\(\)]+/', ' ', $this->content_markdown) ?? $this->content_markdown;

        return str_word_count(trim($plain));
    }

    public function getReadingTimeMinutesAttribute(): int
    {
        return max(1, (int) ceil($this->word_count / 220));
    }

    public function renderContentHtml(): string
    {
        if (! $this->content_markdown) {
            return '';
        }

        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return (string) $converter->convert($this->content_markdown);
    }

    /**
     * Structured SEO metadata quality checks for the sidebar checklist card.
     *
     * @return array<int, array{label: string, detail: string, passed: bool}>
     */
    public function seoChecklist(): array
    {
        $title = (string) ($this->title ?? '');
        $meta = (string) ($this->meta_description ?? '');
        $slug = (string) ($this->slug ?? '');
        $keyword = strtolower(trim($this->target_keyword));
        $wordCount = $this->word_count;

        $titleLen = mb_strlen($title);
        $metaLen = mb_strlen($meta);
        $h2Count = is_array($this->outline) ? count($this->outline) : 0;
        $h3Count = is_array($this->outline)
            ? collect($this->outline)->sum(fn ($section) => is_array($section['h3'] ?? null) ? count($section['h3']) : 0)
            : 0;

        $keywordInTitle = $keyword !== '' && str_contains(strtolower($title), $keyword);
        $keywordInMeta = $keyword !== '' && str_contains(strtolower($meta), $keyword);

        return [
            [
                'label' => 'SEO Title Length',
                'detail' => "{$titleLen} chars (target 40–65)",
                'passed' => $titleLen >= 35 && $titleLen <= 70,
            ],
            [
                'label' => 'Keyword in Title',
                'detail' => $keywordInTitle ? 'Exact target keyword included' : 'Consider including exact phrase',
                'passed' => $keywordInTitle,
            ],
            [
                'label' => 'Meta Description',
                'detail' => "{$metaLen} chars (target 120–165)",
                'passed' => $metaLen >= 110 && $metaLen <= 170,
            ],
            [
                'label' => 'Keyword in Meta Description',
                'detail' => $keywordInMeta ? 'Primary keyword present' : 'Keyword partially matched',
                'passed' => $keywordInMeta,
            ],
            [
                'label' => 'Long-Form Depth',
                'detail' => number_format($wordCount).' words (1,000+ target)',
                'passed' => $wordCount >= 1000,
            ],
            [
                'label' => 'Heading Hierarchy',
                'detail' => "{$h2Count} H2 sections · {$h3Count} H3 subtopics",
                'passed' => $h2Count >= 4,
            ],
            [
                'label' => 'Clean URL Slug',
                'detail' => $slug !== '' ? '/blog/'.$slug : 'Pending slug',
                'passed' => $slug !== '' && (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug),
            ],
        ];
    }

    public function buildStandaloneHtmlExport(): string
    {
        $title = e($this->title ?: $this->target_keyword);
        $meta = e($this->meta_description ?: '');
        $body = $this->renderContentHtml();

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
    <meta name="description" content="{$meta}">
    <style>
        body { font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0F172A; background: #FFFFFF; line-height: 1.7; max-width: 780px; margin: 48px auto; padding: 0 24px; }
        h1 { font-size: 2rem; line-height: 1.25; letter-spacing: -0.02em; margin-bottom: 1rem; }
        h2 { font-size: 1.35rem; margin-top: 2.25rem; margin-bottom: 0.75rem; padding-bottom: 0.4rem; border-bottom: 1px solid #E2E8F0; }
        h3 { font-size: 1.08rem; margin-top: 1.5rem; margin-bottom: 0.5rem; }
        p, li { color: #334155; font-size: 1rem; }
        ul, ol { padding-left: 1.5rem; margin-bottom: 1.25rem; }
        li { margin-bottom: 0.4rem; }
        blockquote { border-left: 3px solid #4F46E5; margin: 1.5rem 0; padding: 0.25rem 1rem; color: #475569; background: #F8FAFC; }
        code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.875em; background: #F1F5F9; padding: 0.15rem 0.35rem; border-radius: 4px; }
        pre { background: #0F172A; color: #F8FAFC; padding: 1rem 1.25rem; border-radius: 8px; overflow-x: auto; }
        pre code { background: transparent; color: inherit; padding: 0; }
    </style>
</head>
<body>
    <article>
        {$body}
    </article>
</body>
</html>
HTML;
    }
}
