<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MobileCatalogService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MobileCatalogController extends Controller
{
    /** @var MobileCatalogService */
    protected $catalog;

    public function __construct(MobileCatalogService $catalog)
    {
        $this->catalog = $catalog;
    }

    /**
     * Full public storefront catalog for offline mobile sync.
     */
    public function index(Request $request)
    {
        $meta = $this->catalog->catalogMeta();
        $etag = $meta['catalog_hash'];

        if ($this->etagMatches($request, $etag)) {
            return $this->notModified($etag);
        }

        $payload = $this->catalog->buildCatalog();

        return response()
            ->json($payload, 200, $this->cacheHeaders($etag));
    }

    /**
     * Lightweight catalog version check for background sync.
     */
    public function version(Request $request)
    {
        $payload = $this->catalog->buildVersionPayload();
        $etag = $payload['catalog_hash'];

        if ($this->etagMatches($request, $etag)) {
            return $this->notModified($etag);
        }

        return response()
            ->json($payload, 200, $this->cacheHeaders($etag, 60));
    }

    protected function etagMatches(Request $request, string $etag): bool
    {
        $incoming = $request->headers->get('If-None-Match');

        if ($incoming === null || $incoming === '') {
            return false;
        }

        $candidates = array_map('trim', explode(',', $incoming));

        foreach ($candidates as $candidate) {
            $candidate = trim($candidate, " \t\"'");
            if ($candidate === $etag || $candidate === 'W/' . $etag) {
                return true;
            }
        }

        return false;
    }

    protected function notModified(string $etag): Response
    {
        return response('', 304, $this->cacheHeaders($etag));
    }

    protected function cacheHeaders(string $etag, int $maxAge = 300): array
    {
        return [
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=' . $maxAge . ', must-revalidate',
            'Access-Control-Expose-Headers' => 'ETag, Cache-Control',
        ];
    }
}
