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

    /** Allowed sub-folders under public/uploads. */
    private const FOLDERS = ['uploads/products', 'uploads/ingredients'];

    public function store(UploadedFile $file, string $folder = self::FOLDER): string
    {
        $folder = in_array($folder, self::FOLDERS, true) ? $folder : self::FOLDER;
        $directory = public_path($folder);
        File::ensureDirectoryExists($directory);

        $name = Str::uuid().'.'.$file->extension();   // random name, never the user's file name
        $file->move($directory, $name);

        return $folder.'/'.$name;
    }

    public function delete(?string $path): void
    {
        foreach (self::FOLDERS as $folder) {
            if ($path && str_starts_with($path, $folder.'/')) {
                File::delete(public_path($path));

                return;
            }
        }
    }
}
