<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MobileThumbService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileThumbController extends Controller
{
    /** @var MobileThumbService */
    protected $thumbs;

    public function __construct(MobileThumbService $thumbs)
    {
        $this->thumbs = $thumbs;
    }

    /**
     * On-demand 400px white-background JPEG thumbnail for a public/uploads image.
     * Never modifies the original upload; falls back to streaming the original if GD fails.
     */
    public function show(Request $request, string $path)
    {
        $source = $this->thumbs->resolveSourcePath($path);
        if ($source === null) {
            abort(404);
        }

        $cachePath = $this->thumbs->ensureThumbnail($source);

        if ($cachePath !== null && is_file($cachePath)) {
            return $this->fileResponse($cachePath, 'image/jpeg', $this->etagForFile($cachePath));
        }

        // Graceful fallback: stream the original so no image ever breaks.
        return $this->fileResponse(
            $source,
            $this->thumbs->guessMime($source),
            $this->etagForFile($source)
        );
    }

    protected function fileResponse(string $absolutePath, string $contentType, string $etag): BinaryFileResponse
    {
        /** @var BinaryFileResponse $response */
        $response = response()->file($absolutePath, [
            'Content-Type' => $contentType,
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=2592000, immutable',
            'Access-Control-Expose-Headers' => 'ETag, Cache-Control',
        ]);

        return $response;
    }

    protected function etagForFile(string $absolutePath): string
    {
        $mtime = (int) @filemtime($absolutePath);
        $size = (int) @filesize($absolutePath);

        return hash('sha256', $absolutePath . '|' . $mtime . '|' . $size);
    }
}
