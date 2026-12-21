<?php

namespace App\Services;

class MobileThumbService
{
    public const MAX_EDGE = 400;
    public const JPEG_QUALITY = 80;
    public const CACHE_DIR = 'mobile-thumbs';

    /** @var string[] */
    protected $allowedExtensions = ['png', 'jpg', 'jpeg', 'jfif', 'webp', 'gif'];

    /**
     * Resolve a request path to a real file under public/uploads/, or null if unsafe/missing.
     */
    public function resolveSourcePath(string $path): ?string
    {
        $path = str_replace('\\', '/', $path);
        $path = rawurldecode($path);
        $path = ltrim($path, '/');

        // Strip a leading "uploads/" if a client includes it.
        if (stripos($path, 'uploads/') === 0) {
            $path = substr($path, strlen('uploads/'));
        }

        if ($path === '' || strpos($path, '..') !== false) {
            return null;
        }

        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment[0] === '.') {
                return null;
            }
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, $this->allowedExtensions, true)) {
            return null;
        }

        $uploadsRoot = realpath(public_path('uploads'));
        if ($uploadsRoot === false || !is_dir($uploadsRoot)) {
            return null;
        }

        $candidate = $uploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        $realPath = realpath($candidate);

        if ($realPath === false || !is_file($realPath)) {
            return null;
        }

        $prefix = $uploadsRoot . DIRECTORY_SEPARATOR;
        if (strpos($realPath, $prefix) !== 0) {
            return null;
        }

        return $realPath;
    }

    /**
     * Relative path under public/uploads/ for a resolved absolute source file.
     */
    public function relativeUploadsPath(string $realSourcePath): string
    {
        $uploadsRoot = realpath(public_path('uploads'));
        $relative = substr($realSourcePath, strlen($uploadsRoot . DIRECTORY_SEPARATOR));

        return str_replace(DIRECTORY_SEPARATOR, '/', $relative);
    }

    /**
     * Cache file path for a source image (keyed by relative path + mtime + size).
     */
    public function cachePathFor(string $realSourcePath): string
    {
        $relative = $this->relativeUploadsPath($realSourcePath);
        $mtime = (int) @filemtime($realSourcePath);
        $size = (int) @filesize($realSourcePath);
        $key = hash('sha256', $relative . '|' . $mtime . '|' . $size);

        return $this->cacheDirectory() . DIRECTORY_SEPARATOR . $key . '.jpg';
    }

    public function cacheDirectory(): string
    {
        return storage_path('app/' . self::CACHE_DIR);
    }

    public function ensureCacheDirectory(): bool
    {
        $dir = $this->cacheDirectory();
        if (is_dir($dir)) {
            return true;
        }

        return @mkdir($dir, 0755, true) || is_dir($dir);
    }

    /**
     * Ensure a cached JPEG exists for the source. Returns cache path on success, null on failure.
     */
    public function ensureThumbnail(string $realSourcePath): ?string
    {
        $cachePath = $this->cachePathFor($realSourcePath);

        if (is_file($cachePath) && filesize($cachePath) > 0) {
            return $cachePath;
        }

        if (!$this->canUseGd()) {
            return null;
        }

        if (!$this->ensureCacheDirectory()) {
            return null;
        }

        return $this->generateThumbnail($realSourcePath, $cachePath) ? $cachePath : null;
    }

    public function canUseGd(): bool
    {
        return function_exists('imagecreatefromstring')
            && function_exists('imagecreatetruecolor')
            && function_exists('imagejpeg');
    }

    /**
     * Guess a Content-Type for streaming the original file.
     */
    public function guessMime(string $realSourcePath): string
    {
        $info = @getimagesize($realSourcePath);
        if (is_array($info) && !empty($info['mime'])) {
            return (string) $info['mime'];
        }

        $extension = strtolower(pathinfo($realSourcePath, PATHINFO_EXTENSION));
        $map = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jfif' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        return $map[$extension] ?? 'application/octet-stream';
    }

    /**
     * Collect relative upload paths for active catalog images (for warming).
     *
     * @return string[]
     */
    public function catalogImageRelativePaths(): array
    {
        $paths = [];

        foreach (\App\Models\Brands::query()->where('status', '2')->whereNotNull('image')->pluck('image') as $image) {
            $image = trim((string) $image);
            if ($image !== '') {
                $paths[] = 'Brands/' . $image;
            }
        }

        foreach (\App\Models\Category::query()->where('status', '2')->whereNotNull('image')->pluck('image') as $image) {
            $image = trim((string) $image);
            if ($image !== '') {
                $paths[] = 'Category/' . $image;
            }
        }

        foreach (\App\Models\Product::query()->where('status', '1')->whereNotNull('product_image')->pluck('product_image') as $image) {
            $image = trim((string) $image);
            if ($image !== '') {
                $paths[] = 'product/product_image/' . $image;
            }
        }

        $listingImages = \App\Models\ListingImages::query()
            ->whereIn('product_id', \App\Models\Product::query()->where('status', '1')->select('id'))
            ->whereNotNull('list_image')
            ->pluck('list_image');

        foreach ($listingImages as $image) {
            $image = trim((string) $image);
            if ($image === '' || preg_match('/\.(mp4|mov|webm|m4v)$/i', $image)) {
                continue;
            }
            $paths[] = 'product/listing_images/' . $image;
        }

        return array_values(array_unique($paths));
    }

    protected function generateThumbnail(string $realSourcePath, string $cachePath): bool
    {
        $binary = @file_get_contents($realSourcePath);
        if ($binary === false || $binary === '') {
            return false;
        }

        $src = @imagecreatefromstring($binary);
        if (!$src) {
            return false;
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($src);
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) {
            imagedestroy($src);
            return false;
        }

        $scale = min(1.0, self::MAX_EDGE / $sw, self::MAX_EDGE / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));

        $canvas = imagecreatetruecolor($dw, $dh);
        if (!$canvas) {
            imagedestroy($src);
            return false;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $dw, $dh, $white);
        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($src);

        $tmp = $cachePath . '.' . uniqid('tmp', true);
        $saved = @imagejpeg($canvas, $tmp, self::JPEG_QUALITY);
        imagedestroy($canvas);

        if (!$saved || !is_file($tmp) || filesize($tmp) < 1) {
            @unlink($tmp);
            return false;
        }

        if (!@rename($tmp, $cachePath)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }
}
