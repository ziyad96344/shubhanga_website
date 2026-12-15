<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class Images
{
    /** Saves an upload as a web-sized WebP under public/. Null when the file cannot be read as an image. */
    public static function save(UploadedFile $file, string $path, int $maxWidth, int $quality = 82): ?string
    {
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $image) {
            return null;
        }
        if (imagesx($image) > $maxWidth) {
            $image = imagescale($image, $maxWidth);
        }
        imagepalettetotruecolor($image);

        $full = public_path(ltrim($path, '/'));
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }

        return imagewebp($image, $full, $quality) ? $path : null;
    }
}
