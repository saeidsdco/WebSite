<?php

namespace App\Models;

use App\Models\Concerns\HasTags;
use App\Support\Fa;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** آموزش؛ گروه‌بندی آن با همان سیستم تگ ابزارها انجام می‌شود. */
#[Fillable(['product_id', 'title', 'kind', 'duration', 'url', 'file_path', 'file_name', 'content', 'show_public', 'show_portal', 'published_at'])]
class Tutorial extends Model
{
    use HasTags;

    public const DISK = 'uploads';
    public const DIRECTORY = 'tutorials';
    public const KINDS = ['video' => 'ویدیو', 'article' => 'مقاله متنی'];

    protected function casts(): array
    {
        return [
            'show_public' => 'boolean',
            'show_portal' => 'boolean',
            'published_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Tutorial $tutorial) => $tutorial->deleteFile());
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(self::DISK)->delete($this->file_path);
        }
    }

    /** aparat | upload | none */
    protected function source(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? 'upload' : ($this->url ? 'aparat' : 'none'));
    }

    /** فایل بارگذاری‌شده یا لینک منبع ویدیو. */
    protected function mediaUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file_path ? asset('uploads/'.$this->file_path) : ($this->url ?: null));
    }

    /** آدرس embed آپارات برای نمایش داخل سایت؛ فقط دامنه‌ی رسمی آپارات پذیرفته می‌شود. */
    protected function embedUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->kind !== 'video' || ! $this->url || $this->file_path) {
                return null;
            }

            $host = strtolower((string) parse_url($this->url, PHP_URL_HOST));
            if ($host !== 'aparat.com' && ! str_ends_with($host, '.aparat.com')) {
                return null;
            }

            $path = (string) parse_url($this->url, PHP_URL_PATH);
            if (str_contains($path, '/video/video/embed/')) {
                return $this->url;
            }

            if (preg_match('~/(?:v|video)/([A-Za-z0-9_-]+)~', $path, $matches)) {
                return 'https://www.aparat.com/video/video/embed/videohash/'.$matches[1].'/vt/frame';
            }

            return null;
        });
    }

    /** داده‌ی مورد استفاده در صفحه‌ی عمومی و پنل آموزش‌ها. */
    public function toPublicArray(): array
    {
        $html = RichText::sanitize((string) $this->content);
        $tags = $this->tags;

        return [
            'id' => 't'.$this->id,
            'title' => $this->title,
            'product' => $this->product?->name,
            'product_id' => $this->product_id,
            'kind' => $this->kind === 'article' ? 'article' : 'video',
            'duration' => $this->duration ? Fa::digits($this->duration) : null,
            'url' => $this->kind === 'video' ? $this->media_url : null,
            'embed_url' => $this->embed_url,
            'is_file' => (bool) $this->file_path,
            'is_video_file' => $this->file_path && in_array(strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION)), ['mp4', 'webm', 'ogv', 'ogg', 'mov', 'm4v'], true),
            'content' => Str::limit(RichText::plain($html), 180),
            'content_html' => $html,
            'published_at' => $this->published_at ? Fa::jalali($this->published_at) : null,
            'tags' => $tags->pluck('name')->all(),
            'tag_ids' => $tags->pluck('id')->map(fn ($id) => (string) $id)->all(),
        ];
    }
}
