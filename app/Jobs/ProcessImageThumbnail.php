<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ProcessImageThumbnail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;
    public int $timeout = 60;

    public function __construct(public string $sourcePath, public string $thumbnailPath, public int $maxDimension = 640) { $this->maxDimension = (int) config('helpconnect.media.thumbnail_max_dimension', $maxDimension); }

    public function handle(): void
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) return;
        $disk = Storage::disk('public');
        $contents = $disk->get($this->sourcePath);
        $source = @imagecreatefromstring($contents);
        if (! $source) return;
        $width = imagesx($source); $height = imagesy($source);
        $scale = min(1, $this->maxDimension / max($width, $height));
        $newWidth = max(1, (int) ($width * $scale)); $newHeight = max(1, (int) ($height * $scale));
        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($thumb, false); imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        ob_start(); imagewebp($thumb, null, 82); $binary = ob_get_clean();
        $disk->put($this->thumbnailPath, $binary);
        imagedestroy($thumb); imagedestroy($source);
    }
}
