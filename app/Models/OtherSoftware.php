<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Attributes\\Fillable;
use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Http\\UploadedFile;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Support\\Str;

/** نرم‌افزارهای مستقل قابل دانلود از صفحه اصلی سایت. */
#[Fillable(['name', 'file_path', 'file_name', 'file_size', 'file_url'])]
class OtherSoftware extends Model
{
    protected $table = 'other_software';
    public const DISK = 'local';
    public const DIRECTORY = 'other-software';

    protected static function booted(): void
    {
        static::deleting(fn (OtherSoftware $software) => $software->deleteFile());
    }

    /** @return array{file_path:string,file_name:string,file_size:int} */
    public static function fileAttributes(UploadedFile $upload): array
    {
        return [
            'file_path' => $upload->storeAs(self::DIRECTORY, Str::uuid()->toString().'.exe', self::DISK),
            'file_name' => mb_substr(basename(str_replace('\\\\', '/', $upload->getClientOriginalName())), 0, 255),
            'file_size' => (int) $upload->getSize(),
        ];
    }

    public function deleteFile(): void
    {
        if ($this->file_path) {
            Storage::disk(self::DISK)->delete($this->file_path);
        }
    }
}
