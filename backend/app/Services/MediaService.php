<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class MediaService
{
    /**
     * Store an uploaded image on the public disk and return its public URL.
     *
     * The file extension is derived from the file's real content, never from
     * the client-supplied name, so a "shell.php" upload can't end up executable.
     */
    public function upload(UploadedFile $file, string $folder = 'blogs'): string
    {
        $extension = $file->extension() ?: 'bin';
        $fileName = time() . '_' . Str::random(12) . '.' . $extension;

        $path = $file->storeAs($folder, $fileName, 'public');

        return asset('storage/' . $path);
    }
}
