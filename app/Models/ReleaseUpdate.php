<?php

namespace App\Models;

use App\Models\Concerns\StoresZipFile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** آپدیت یک فایل نصبی (ضروری یا اختیاری). */
#[Fillable(['release_file_id', 'version', 'is_required', 'description', 'file_path', 'file_name', 'file_size'])]
class ReleaseUpdate extends Model
{
    use StoresZipFile;

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function releaseFile(): BelongsTo
    {
        return $this->belongsTo(ReleaseFile::class);
    }
}
