<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use App\Jobs\ProcessImageThumbnail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MicrositeMediaService
{
    public function store(UploadedFile $file, string $folder): array
    {
        $disk = Storage::disk('public');
        $path = $file->store($folder, 'public');
        $thumbnailPath = $folder.'/thumbs/'.Str::uuid().'.webp';
        ProcessImageThumbnail::dispatch($path, $thumbnailPath);
        return ['path' => $path, 'thumbnail_path' => $thumbnailPath];
    }
}
