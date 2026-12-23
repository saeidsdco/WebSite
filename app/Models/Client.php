<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** مشتری / شرکت همکار در نوار مشتریان صفحه اصلی (مدیریت ← تبلیغات و تخفیفات). */
#[Fillable(['name', 'logo_path', 'icon', 'is_active', 'sort_order'])]
class Client extends Model
{
    public const DISK = 'uploads';

    public const DIRECTORY = 'clients';

    /** آیکون جایگزین (وقتی لوگو نیست) ⇒ عنوان */
    public const ICONS = [
        'apartment' => 'ساختمان / شرکت',
        'factory' => 'کارخانه و صنعت',
        'engineering' => 'مهندسی و پیمانکاری',
        'local_shipping' => 'پخش و بازرگانی',
        'oil_barrel' => 'نفت و پتروشیمی',
        'agriculture' => 'کشاورزی و کشت‌وصنعت',
        'precision_manufacturing' => 'فنی و تولیدی',
        'storefront' => 'فروشگاهی و خدماتی',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Client $client) => $client->deleteLogo());
    }

    public function deleteLogo(): void
    {
        if ($this->logo_path) {
            Storage::disk(self::DISK)->delete($this->logo_path);
        }
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path ? asset('uploads/'.$this->logo_path) : null);
    }

    /** همان شکلی که نوار مشتریان home.blade.php می‌خواند. */
    public function toPublicArray(): array
    {
        return ['name' => $this->name, 'logo' => $this->logo_url, 'icon' => $this->icon ?: 'apartment'];
    }

    /** مشتریان فعال به ترتیب نمایش، آماده‌ی صفحه اصلی. @return array<int, array<string, mixed>> */
    public static function forHome(): array
    {
        return self::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->map->toPublicArray()->all();
    }
}
