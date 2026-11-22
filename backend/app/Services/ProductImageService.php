<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Saves product photos into public/uploads/products so the web server can
 * serve them directly (no storage:link symlink needed on Windows).
 */
class ProductImageService
{
    private const FOLDER = 'uploads/products';

    public function store(UploadedFile $file): string
    {
        $directory = public_path(self::FOLDER);
        File::ensureDirectoryExists($directory);

        $name = Str::uuid().'.'.$file->extension();   // random name, never the user's file name
        $file->move($directory, $name);

        return self::FOLDER.'/'.$name;
    }

    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER.'/')) {
            File::delete(public_path($path));
        }
    }
}
