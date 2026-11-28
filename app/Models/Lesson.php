<?php

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

#[Fillable(['course_module_id', 'title', 'order', 'content_html', 'video_url'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /**
     * HTML урока приходит из Trix-редактора и выводится слушателям через {!! !!},
     * поэтому очищается при записи: остаются только безопасные теги и ссылки http(s)/mailto.
     */
    protected function contentHtml(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::sanitizeHtml($value),
        );
    }

    /**
     * Безопасный HTML для вывода — на случай записей, сохранённых до появления очистки.
     */
    public function safeContentHtml(): string
    {
        return self::sanitizeHtml($this->content_html) ?? '';
    }

    public static function sanitizeHtml(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }

        static $sanitizer = null;

        $sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https'])
                ->allowRelativeLinks()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(1_000_000)
        );

        return $sanitizer->sanitize($html);
    }

    public function courseModule(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(LessonFile::class);
    }

    public function test(): HasOne
    {
        return $this->hasOne(Test::class);
    }

    /**
     * Turn a YouTube watch/share URL into an embeddable player URL.
     * Returns null if video_url isn't set or isn't a recognisable YouTube link.
     */
    public function videoEmbedUrl(): ?string
    {
        if (! $this->video_url) {
            return null;
        }

        $videoId = match (true) {
            (bool) preg_match('#youtu\.be/([\w-]{11})#', $this->video_url, $m) => $m[1],
            (bool) preg_match('#[?&]v=([\w-]{11})#', $this->video_url, $m) => $m[1],
            (bool) preg_match('#youtube\.com/embed/([\w-]{11})#', $this->video_url, $m) => $m[1],
            default => null,
        };

        return $videoId ? "https://www.youtube.com/embed/{$videoId}" : null;
    }
}
