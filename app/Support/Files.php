<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class Files
{
    /** Saves an uploaded PDF under public/files with a readable name. */
    public static function savePdf(UploadedFile $file, string $name): string
    {
        $name = (Str::slug($name) ?: 'file').'-'.Str::lower(Str::random(6)).'.pdf';
        $file->move(public_path('files'), $name);

        return '/files/'.$name;
    }

    /** Where a free resource links to: its file, or the form to ask for it. */
    public static function resourceUrl(array $resource): string
    {
        return match (true) {
            ! empty($resource['teachers']) => route('forms.show', 'specimen-copy'),
            ! empty($resource['file']) => $resource['file'],
            default => route('forms.show', 'contact'),
        };
    }

    /** Deletes a file this panel uploaded. Files that came with the website stay. */
    public static function remove(?string $path): void
    {
        $path = strtok((string) $path, '?');
        if (preg_match('~^/(files|images/(content|gallery|brand/custom))/[\w./-]+$~', $path) && ! str_contains($path, '..') && is_file(public_path($path))) {
            unlink(public_path($path));
        }
    }
}
