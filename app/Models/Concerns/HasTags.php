<?php

namespace App\Models\Concerns;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;

/**
 * تگ‌پذیری یک مدل (سوال متداول و بعداً ابزار، آموزش و …).
 * نام کوتاه مدل باید در Relation::morphMap (AppServiceProvider) ثبت شود؛ همان نام، scope تگ‌های آن بخش است.
 * استفاده: `use HasTags;` در مدل، `$model->syncTags($names)` در کنترلر، `<x-tag-input>` در فرم.
 */
trait HasTags
{
    public static function bootHasTags(): void
    {
        // با حذف آیتم، اتصال‌هایش و تگ‌های بی‌استفاده‌شده هم پاک می‌شوند
        static::deleting(fn ($model) => $model->syncTags([]));
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('tags.name');
    }

    /** بخشی که تگ‌های این مدل مال آن است (نام کوتاه مدل در morphMap). */
    public static function tagScope(): string
    {
        return (new static)->getMorphClass();
    }

    /** همه‌ی تگ‌های تعریف‌شده‌ی این بخش، به ترتیب نام. */
    public static function availableTags(): Collection
    {
        return Tag::where('scope', static::tagScope())->orderBy('name')->get();
    }

    /**
     * تگ‌های آیتم را با فهرست نام‌ها یکی می‌کند: نام تازه = تگ جدید، نام موجود = همان تگ قبلی.
     * تگی که دیگر هیچ آیتمی ندارد حذف می‌شود.
     *
     * @param  array<int, string>  $names
     */
    public function syncTags(array $names): void
    {
        $scope = static::tagScope();
        $existing = Tag::where('scope', $scope)->get()->keyBy(fn (Tag $tag) => Tag::key($tag->name));
        $ids = [];

        foreach ($names as $name) {
            $name = mb_substr(Tag::clean($name), 0, Tag::MAX_LENGTH);
            if ($name === '') {
                continue;
            }
            $key = Tag::key($name);
            if (! $existing->has($key)) {
                $existing->put($key, Tag::create(['scope' => $scope, 'name' => $name]));
            }
            $ids[] = $existing->get($key)->id;
        }

        $this->tags()->sync(array_unique($ids));
        $this->unsetRelation('tags');

        Tag::where('scope', $scope)->whereNotIn('id', DB::table('taggables')->select('tag_id'))->delete();
    }
}
