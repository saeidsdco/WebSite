<?php

namespace App\Models\Concerns;

use App\Models\ReleaseFile;
use App\Support\Fa;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * فایل ZIP یک نسخه (فایل نصبی یا آپدیت): روی دیسک خصوصی نگه داشته می‌شود و فقط از route دانلودِ دارای ورود داده می‌شود.
 * ستون‌ها: version (major.minor لاتین)، file_path، file_name، file_size.
 */
trait StoresZipFile
{
    public static function bootStoresZipFile(): void
    {
        static::deleting(fn ($model) => $model->deleteFile());
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(ReleaseFile::DISK)->delete($this->file_path);
        }
    }

    /** @return array{file_path: string, file_name: string, file_size: int} */
    public static function zipAttributes(UploadedFile $upload): array
    {
        return [
            'file_path' => $upload->storeAs(ReleaseFile::DIRECTORY, Str::uuid()->toString().'.zip', ReleaseFile::DISK),
            'file_name' => mb_substr(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 0, 255),
            'file_size' => (int) $upload->getSize(),
        ];
    }

    protected function versionFa(): Attribute
    {
        return Attribute::get(fn () => Fa::digits($this->version));
    }

    protected function sizeLabel(): Attribute
    {
        return Attribute::get(fn () => Fa::fileSize((int) $this->file_size));
    }
}
