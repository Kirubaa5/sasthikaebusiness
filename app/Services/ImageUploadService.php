<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageUploadService
{
    public function store(UploadedFile $file): string
    {
        Validator::make(['upload' => $file], ['upload' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120']])->validate();
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            throw ValidationException::withMessages(['upload' => 'Image processing is unavailable. Enable PHP GD with WebP support.']);
        }
        $info = @getimagesize($file->getPathname());
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000 || $info[0] * $info[1] > 16000000) {
            throw ValidationException::withMessages(['upload' => 'Image dimensions exceed the safe 16 megapixel / 8000 pixel limit.']);
        }
        $source = @imagecreatefromstring(file_get_contents($file->getPathname()));
        if (!$source) {
            throw ValidationException::withMessages(['upload' => 'The image could not be decoded.']);
        }
        $scale = min(1, 2000 / max($info[0], $info[1]));
        $image = imagecreatetruecolor(max(1, (int) ($info[0] * $scale)), max(1, (int) ($info[1] * $scale)));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $info[0], $info[1]);
        ob_start();
        try {
            $encoded = imagewebp($image, null, 85);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($source);
            imagedestroy($image);
        }
        if (!$encoded || !$bytes) {
            throw ValidationException::withMessages(['upload' => 'The image could not be encoded.']);
        }
        $path = 'uploads/'.Str::uuid().'.webp';
        if (!Storage::disk('public')->put($path, $bytes)) {
            throw ValidationException::withMessages(['upload' => 'The processed image could not be stored.']);
        }
        // The HTTP temporary original is never copied to public storage.
        return 'storage/'.$path;
    }
}
