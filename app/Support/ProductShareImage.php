<?php

namespace App\Support;

class ProductShareImage
{
    public const SIZE = 800;

    /**
     * A small JPEG WhatsApp can show as the link picture.
     * Big product photos get skipped, and WhatsApp then uses the site logo.
     */
    public static function fromPublicFile(?string $relativePath): array
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        $fallbackUrl = asset($relativePath !== '' ? $relativePath : 'stc_css/images/shaarco-logo.png');

        if ($relativePath === '') {
            return self::pack(asset('stc_css/images/shaarco-logo.png'), null, null);
        }

        $source = public_path($relativePath);
        if (!is_file($source)) {
            return self::pack($fallbackUrl, null, null);
        }

        $cacheName = pathinfo($relativePath, PATHINFO_FILENAME) . '.jpg';
        $cacheDir = public_path('uploads/og');
        $cachePath = $cacheDir . DIRECTORY_SEPARATOR . $cacheName;

        $fresh = is_file($cachePath) && filemtime($cachePath) >= filemtime($source);
        if (!$fresh && !self::write($source, $cacheDir, $cachePath)) {
            return self::pack($fallbackUrl, null, null);
        }

        return self::pack(asset('uploads/og/' . $cacheName), self::SIZE, self::SIZE);
    }

    private static function pack(string $url, ?int $width, ?int $height): array
    {
        return [
            'url' => $url,
            'width' => $width,
            'height' => $height,
        ];
    }

    private static function write(string $source, string $cacheDir, string $dest): bool
    {
        if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
            return false;
        }

        $info = @getimagesize($source);
        if (!$info) {
            return false;
        }

        $src = self::load($source, (string) ($info['mime'] ?? ''));
        if (!$src) {
            return false;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) {
            imagedestroy($src);
            return false;
        }

        $box = self::SIZE - 48;
        $scale = min($box / $sw, $box / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));

        $canvas = imagecreatetruecolor(self::SIZE, self::SIZE);
        if (!$canvas) {
            imagedestroy($src);
            return false;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, self::SIZE, self::SIZE, $white);
        imagecopyresampled(
            $canvas,
            $src,
            (int) ((self::SIZE - $dw) / 2),
            (int) ((self::SIZE - $dh) / 2),
            0,
            0,
            $dw,
            $dh,
            $sw,
            $sh
        );
        imagedestroy($src);

        $tmp = $dest . '.tmp';
        $saved = false;
        foreach ([82, 68, 52, 40] as $quality) {
            if (!@imagejpeg($canvas, $tmp, $quality)) {
                continue;
            }
            $saved = true;
            if (@filesize($tmp) <= 280 * 1024) {
                break;
            }
        }
        imagedestroy($canvas);

        if (!$saved || !is_file($tmp)) {
            @unlink($tmp);
            return false;
        }

        if (is_file($dest)) {
            @unlink($dest);
        }

        return @rename($tmp, $dest);
    }

    private static function load(string $path, string $mime)
    {
        switch ($mime) {
            case 'image/png':
                $img = @imagecreatefrompng($path);
                break;
            case 'image/gif':
                $img = @imagecreatefromgif($path);
                break;
            case 'image/webp':
                $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
                break;
            case 'image/jpeg':
            case 'image/jpg':
            case 'image/pjpeg':
                $img = @imagecreatefromjpeg($path);
                break;
            default:
                $raw = @file_get_contents($path);
                $img = $raw ? @imagecreatefromstring($raw) : false;
                break;
        }

        if (!$img) {
            return false;
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($img);
        }

        return $img;
    }
}
