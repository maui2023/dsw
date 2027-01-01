<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorageHelper
{
    /**
     * Save a base64 data URL image (from camera snapshot) to public disk.
     */
    public static function storeBase64Image(?string $dataUrl, string $directory): ?string
    {
        if (! $dataUrl || ! preg_match('/^data:image\/(png|jpe?g|webp);base64,(.+)$/i', $dataUrl, $matches)) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $binary = base64_decode($matches[2], true);

        if ($binary === false || strlen($binary) === 0 || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $filename = trim($directory, '/') . '/' . Str::uuid()->toString() . '.' . $ext;
        Storage::disk('public')->put($filename, $binary);

        return $filename;
    }
}
