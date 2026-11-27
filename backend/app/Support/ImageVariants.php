<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Creates optimised WebP versions of uploaded photos so the front end
 * loads quickly: "-sm" (card size) and "-lg" (gallery size).
 */
class ImageVariants
{
    public const SIZES = ['sm' => 800, 'lg' => 1800];

    public static function variantPath(string $path, string $size): string
    {
        $info = pathinfo($path);
        $dir = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return "{$dir}variants/{$info['filename']}-{$size}.webp";
    }

    public static function make(string $path): void
    {
        $disk = Storage::disk('public');
        if (! $disk->exists($path) || ! function_exists('imagewebp')) {
            return;
        }

        $missing = array_filter(self::SIZES, fn ($w, $size) => ! $disk->exists(self::variantPath($path, $size)), ARRAY_FILTER_USE_BOTH);
        if (! $missing) {
            return;
        }

        $src = @imagecreatefromstring($disk->get($path));
        if (! $src) {
            return;
        }
        $w = imagesx($src);
        $h = imagesy($src);

        foreach ($missing as $size => $maxW) {
            $nw = min($w, $maxW);
            $nh = (int) round($h * ($nw / $w));
            $dst = imagecreatetruecolor($nw, $nh);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            ob_start();
            imagewebp($dst, null, 80);
            $disk->put(self::variantPath($path, $size), ob_get_clean());
            imagedestroy($dst);
        }
        imagedestroy($src);
    }

    /** Public URLs for one stored image, falling back to the original. */
    public static function urls(?string $path): ?array
    {
        if (! $path) {
            return null;
        }
        $disk = Storage::disk('public');
        $out = ['original' => $disk->url($path)];
        foreach (array_keys(self::SIZES) as $size) {
            $v = self::variantPath($path, $size);
            $out[$size] = $disk->exists($v) ? $disk->url($v) : $out['original'];
        }

        return $out;
    }
}
