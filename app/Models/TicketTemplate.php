<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * متن آماده‌ی پاسخ تیکت؛ موضوع برای دکمه‌ی انتخاب و متن برای درج در کادر پاسخ استفاده می‌شود.
 */
#[Fillable(['subject', 'template_text'])]
class TicketTemplate extends Model
{
}
