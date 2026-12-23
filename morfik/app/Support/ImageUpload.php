<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Kapak görseli yükleme: public_uploads diskine yazar, GD varsa 1600 px'e küçültür. */
final class ImageUpload
{
    public static function store(UploadedFile $file, string $dir, int $maxWidth = 1600): string
    {
        $ext = $file->extension() === 'png' ? 'png' : ($file->extension() === 'webp' ? 'webp' : 'jpg');
        $name = $dir.'/'.Str::lower(Str::random(20)).'.'.$ext;
        $contents = $file->get();

        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($contents)) !== false) {
            if (imagesx($img) > $maxWidth) {
                $img = imagescale($img, $maxWidth, -1, IMG_BICUBIC);
            }
            ob_start();
            match ($ext) {
                'png' => imagepng($img, null, 6),
                'webp' => imagewebp($img, null, 82),
                default => imagejpeg($img, null, 84),
            };
            $contents = (string) ob_get_clean();
        }

        Storage::disk('public_uploads')->put($name, $contents);

        return $name;
    }

    public static function delete(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'seed/')) {
            Storage::disk('public_uploads')->delete($path);
        }
    }
}
