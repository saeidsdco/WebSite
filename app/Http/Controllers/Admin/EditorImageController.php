<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Shared editor image upload; route requires auth + admin and CSRF. */
class EditorImageController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096']]);
        $file = $request->file('image');
        $extension = match ($file->getMimeType()) { 'image/png' => 'png', 'image/webp' => 'webp', default => 'jpg' };
        $path = $file->storeAs('rich-editor', Str::uuid().'.'.$extension, 'uploads');
        abort_unless($path, 500, 'ذخیرهٔ تصویر انجام نشد.');
        return response()->json(['url' => '/uploads/'.$path], 201);
    }
}
