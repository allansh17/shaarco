<?php

namespace App\Services;

class ImageOptimizeService
{
    public const SIZE_THUMB = 'thumb';
    public const SIZE_LARGE = 'large';

    /** Max longest edge in pixels per size. */
    public const SIZE_MAX_EDGE = [
        self::SIZE_THUMB => 480,
        self::SIZE_LARGE => 1600,
    ];

    /** Encode quality (0-100) per size. */
    public const SIZE_QUALITY = [
        self::SIZE_THUMB => 78,
        self::SIZE_LARGE => 85,
    ];

    /** @var string[] */
    protected $allowedExtensions = ['png', 'jpg', 'jpeg', 'jfif', 'webp', 'gif'];

    /** Relative upload folders scanned by the artisan command. */
    public const SCAN_DIRECTORIES = [
        'slider_image',
        'Brands',
        'Category',
        'SubCategory',
        'ad_image',
        'product/product_image',
        'product/listing_images',
        'product_feature',
        'page',
        'ck_images',
    ];

    /**
     * Absolute path to a generated variant, or null if unavailable.
     */
    public function variantAbsolutePath(string $relativeUnderUploads, string $size = self::SIZE_THUMB): ?string
    {
        $source = $this->resolveSourcePath($relativeUnderUploads);
        if ($source === null) {
            return null;
        }

        $relative = $this->relativeUploadsPath($source);
        $paths = $this->expectedVariantPaths($relative, $source, $size);

        foreach ($paths as $absolute) {
            if (is_file($absolute) && filesize($absolute) > 0) {
                return $absolute;
            }
        }

        return null;
    }

    /**
     * Public URL for an optimized variant, falling back to the original.
     *
     * @param string|null $relativeUnderUploads Path relative to public/uploads (e.g. Brands/foo.png)
     */
    public function url(?string $relativeUnderUploads, string $size = self::SIZE_THUMB): string
    {
        $relativeUnderUploads = $this->normalizeRelative($relativeUnderUploads);
        if ($relativeUnderUploads === '') {
            return '';
        }

        $variant = $this->variantAbsolutePath($relativeUnderUploads, $size);
        if ($variant !== null) {
            $uploadsRoot = realpath(public_path('uploads'));
            $relative = substr($variant, strlen($uploadsRoot . DIRECTORY_SEPARATOR));
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);

            return asset('uploads/' . $relative);
        }

        return asset('uploads/' . $relativeUnderUploads);
    }

    /**
     * Width/height of the variant (or original) for width/height attributes.
     *
     * @return array{0:?int,1:?int}
     */
    public function dimensions(?string $relativeUnderUploads, string $size = self::SIZE_THUMB): array
    {
        $relativeUnderUploads = $this->normalizeRelative($relativeUnderUploads);
        if ($relativeUnderUploads === '') {
            return [null, null];
        }

        $path = $this->variantAbsolutePath($relativeUnderUploads, $size);
        if ($path === null) {
            $path = $this->resolveSourcePath($relativeUnderUploads);
        }
        if ($path === null) {
            return [null, null];
        }

        $info = @getimagesize($path);
        if (!is_array($info)) {
            return [null, null];
        }

        return [(int) $info[0], (int) $info[1]];
    }

    /**
     * Generate thumb + large variants for one source file. Never modifies the original.
     *
     * @return array{generated:string[],skipped:string[],failed:string[]}
     */
    public function optimizeRelative(string $relativeUnderUploads, bool $force = false): array
    {
        $result = ['generated' => [], 'skipped' => [], 'failed' => []];
        $source = $this->resolveSourcePath($relativeUnderUploads);
        if ($source === null) {
            $result['failed'][] = $relativeUnderUploads;

            return $result;
        }

        return $this->optimizeAbsolute($source, $force);
    }

    /**
     * @return array{generated:string[],skipped:string[],failed:string[]}
     */
    public function optimizeAbsolute(string $absoluteSource, bool $force = false): array
    {
        $result = ['generated' => [], 'skipped' => [], 'failed' => []];
        $relative = $this->relativeUploadsPath($absoluteSource);

        if (!$this->canProcess()) {
            $result['failed'][] = $relative;

            return $result;
        }

        foreach ([self::SIZE_THUMB, self::SIZE_LARGE] as $size) {
            $targets = $this->expectedVariantPaths($relative, $absoluteSource, $size);
            if ($targets === []) {
                $result['failed'][] = $relative . ':' . $size;
                continue;
            }

            $primary = $targets[0];
            if (!$force && is_file($primary) && filesize($primary) > 0) {
                $result['skipped'][] = $this->publicRelativeFromAbsolute($primary);
                continue;
            }

            $write = $this->writeVariant($absoluteSource, $primary, $size);
            if ($write === true) {
                $result['generated'][] = $this->publicRelativeFromAbsolute($primary);
            } elseif ($write === 'skip') {
                // Original is already small enough that a variant would not help.
                $result['skipped'][] = $this->publicRelativeFromAbsolute($primary) . ' (original already compact)';
            } else {
                $result['failed'][] = $this->publicRelativeFromAbsolute($primary);
            }
        }

        return $result;
    }

    /**
     * Optimize right after a public upload. Safe no-op if GD is missing.
     */
    public function optimizeUploadedFile(string $storePath, string $filename): void
    {
        $storePath = trim(str_replace('\\', '/', $storePath), '/');
        if (stripos($storePath, 'uploads/') === 0) {
            $storePath = substr($storePath, strlen('uploads/'));
        }
        $relative = trim($storePath . '/' . ltrim($filename, '/'), '/');
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            return;
        }

        try {
            $this->optimizeRelative($relative, false);
        } catch (\Throwable $e) {
            // Never break uploads if optimization fails.
            \Log::warning('Image optimize after upload failed: ' . $e->getMessage(), [
                'path' => $relative,
            ]);
        }
    }

    public function canProcess(): bool
    {
        return function_exists('imagecreatefromstring')
            && function_exists('imagecreatetruecolor')
            && (function_exists('imagewebp') || function_exists('imagejpeg') || function_exists('imagepng'));
    }

    public function prefersWebp(): bool
    {
        return function_exists('imagewebp');
    }

    /**
     * Resolve a request path to a real file under public/uploads/, or null if unsafe/missing.
     */
    public function resolveSourcePath(?string $path): ?string
    {
        $path = $this->normalizeRelative($path);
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

        // Skip already-optimized outputs and non-image media named like images.
        if (strpos($path, '/optimized/') !== false || strpos($path, 'optimized/') === 0) {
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

    public function relativeUploadsPath(string $realSourcePath): string
    {
        $uploadsRoot = realpath(public_path('uploads'));
        $relative = substr($realSourcePath, strlen($uploadsRoot . DIRECTORY_SEPARATOR));

        return str_replace(DIRECTORY_SEPARATOR, '/', $relative);
    }

    /**
     * List relative upload paths for batch optimization.
     *
     * @return string[]
     */
    public function discoverRelativePaths(?string $onlyDirectory = null): array
    {
        $uploadsRoot = public_path('uploads');
        if (!is_dir($uploadsRoot)) {
            return [];
        }

        $dirs = self::SCAN_DIRECTORIES;
        if ($onlyDirectory !== null && $onlyDirectory !== '') {
            $onlyDirectory = trim(str_replace('\\', '/', $onlyDirectory), '/');
            if (stripos($onlyDirectory, 'uploads/') === 0) {
                $onlyDirectory = substr($onlyDirectory, strlen('uploads/'));
            }
            $dirs = [$onlyDirectory];
        }

        $paths = [];
        foreach ($dirs as $dir) {
            $absoluteDir = $uploadsRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (!is_dir($absoluteDir)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($absoluteDir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                /** @var \SplFileInfo $file */
                if (!$file->isFile()) {
                    continue;
                }

                $full = $file->getPathname();
                // Skip nested optimized/ folders
                $norm = str_replace(DIRECTORY_SEPARATOR, '/', $full);
                if (strpos($norm, '/optimized/') !== false) {
                    continue;
                }

                $ext = strtolower($file->getExtension());
                if (!in_array($ext, $this->allowedExtensions, true)) {
                    continue;
                }

                $relative = substr($full, strlen(rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR));
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
                $paths[] = $relative;
            }
        }

        sort($paths);

        return array_values(array_unique($paths));
    }

    /**
     * Fingerprint used in variant filenames (changes when the original changes).
     */
    public function fingerprint(string $absoluteSource): string
    {
        $mtime = (int) @filemtime($absoluteSource);
        $size = (int) @filesize($absoluteSource);

        return substr(hash('sha256', $this->relativeUploadsPath($absoluteSource) . '|' . $mtime . '|' . $size), 0, 8);
    }

    /**
     * Preferred then fallback absolute paths for a size.
     *
     * @return string[]
     */
    protected function expectedVariantPaths(string $relativeUnderUploads, string $absoluteSource, string $size): array
    {
        if (!isset(self::SIZE_MAX_EDGE[$size])) {
            return [];
        }

        $dir = dirname($relativeUnderUploads);
        $stem = pathinfo($relativeUnderUploads, PATHINFO_FILENAME);
        $hash = $this->fingerprint($absoluteSource);
        $baseDir = public_path('uploads') . DIRECTORY_SEPARATOR
            . ($dir === '.' ? '' : str_replace('/', DIRECTORY_SEPARATOR, $dir) . DIRECTORY_SEPARATOR)
            . 'optimized';

        $paths = [];
        if ($this->prefersWebp()) {
            $paths[] = $baseDir . DIRECTORY_SEPARATOR . $stem . '.' . $size . '.' . $hash . '.webp';
        }

        // JPEG fallback (or only format when WebP unavailable). Transparent PNGs
        // still get a JPEG with a white canvas so every client can render them.
        $paths[] = $baseDir . DIRECTORY_SEPARATOR . $stem . '.' . $size . '.' . $hash . '.jpg';

        return $paths;
    }

    /**
     * @return bool|string true on success, false on hard failure, "skip" when a variant would not help
     */
    protected function writeVariant(string $absoluteSource, string $absoluteTarget, string $size)
    {
        $binary = @file_get_contents($absoluteSource);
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
        if (function_exists('imagealphablending')) {
            @imagealphablending($src, true);
        }
        if (function_exists('imagesavealpha')) {
            @imagesavealpha($src, true);
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) {
            imagedestroy($src);

            return false;
        }

        $maxEdge = self::SIZE_MAX_EDGE[$size];
        $quality = self::SIZE_QUALITY[$size];
        $scale = min(1.0, $maxEdge / $sw, $maxEdge / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));

        $canvas = imagecreatetruecolor($dw, $dh);
        if (!$canvas) {
            imagedestroy($src);

            return false;
        }

        $ext = strtolower(pathinfo($absoluteTarget, PATHINFO_EXTENSION));
        $isWebp = $ext === 'webp';

        if ($isWebp) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $dw, $dh, $transparent);
            imagealphablending($canvas, true);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $dw, $dh, $white);
        }

        imagecopyresampled($canvas, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($src);

        $dir = dirname($absoluteTarget);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            imagedestroy($canvas);

            return false;
        }

        $tmp = $absoluteTarget . '.' . uniqid('tmp', true);
        $saved = false;
        if ($isWebp && function_exists('imagewebp')) {
            $saved = @imagewebp($canvas, $tmp, $quality);
        } elseif (function_exists('imagejpeg')) {
            $saved = @imagejpeg($canvas, $tmp, $quality);
        }
        imagedestroy($canvas);

        if (!$saved || !is_file($tmp) || filesize($tmp) < 1) {
            @unlink($tmp);

            return false;
        }

        // Skip publishing when the encoded file is not smaller and we did not resize.
        // (Resized variants are kept even if compression is imperfect.)
        $originalSize = (int) @filesize($absoluteSource);
        if ($originalSize > 0 && filesize($tmp) >= $originalSize && $scale >= 0.999) {
            @unlink($tmp);

            return 'skip';
        }

        if (is_file($absoluteTarget)) {
            @unlink($absoluteTarget);
        }

        if (!@rename($tmp, $absoluteTarget)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }

    protected function publicRelativeFromAbsolute(string $absolute): string
    {
        $uploadsRoot = realpath(public_path('uploads'));
        if ($uploadsRoot && strpos($absolute, $uploadsRoot . DIRECTORY_SEPARATOR) === 0) {
            return 'uploads/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, strlen($uploadsRoot . DIRECTORY_SEPARATOR)));
        }

        return $absolute;
    }

    protected function normalizeRelative(?string $path): string
    {
        if ($path === null) {
            return '';
        }

        $path = str_replace('\\', '/', trim($path));
        $path = ltrim($path, '/');
        if (stripos($path, 'uploads/') === 0) {
            $path = substr($path, strlen('uploads/'));
        }

        return $path;
    }
}
