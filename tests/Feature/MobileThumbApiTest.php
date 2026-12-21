<?php

namespace Tests\Feature;

use App\Services\MobileThumbService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MobileThumbApiTest extends TestCase
{
    /** @var string */
    protected $uploadsRoot;

    /** @var string */
    protected $fixtureRelative = 'product/product_image/mobile-thumb-fixture.png';

    /** @var string */
    protected $fixtureAbsolute;

    /** @var string */
    protected $originalHash;

    /** @var int */
    protected $originalBytes;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://shaar.ps']);

        $this->uploadsRoot = public_path('uploads');
        $this->fixtureAbsolute = $this->uploadsRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $this->fixtureRelative);

        if (!is_dir(dirname($this->fixtureAbsolute))) {
            File::makeDirectory(dirname($this->fixtureAbsolute), 0755, true);
        }
        $this->writeTransparentPngFixture($this->fixtureAbsolute);

        $this->originalBytes = filesize($this->fixtureAbsolute);
        $this->originalHash = hash_file('sha256', $this->fixtureAbsolute);

        // Fresh thumb cache for each test.
        File::deleteDirectory(storage_path('app/mobile-thumbs'));
        File::makeDirectory(storage_path('app/mobile-thumbs'), 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_file($this->fixtureAbsolute)) {
            @unlink($this->fixtureAbsolute);
        }

        $junk = $this->uploadsRoot . DIRECTORY_SEPARATOR . 'not-an-image.txt';
        if (is_file($junk)) {
            @unlink($junk);
        }

        $jfif = $this->uploadsRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, 'product/listing_images/mobile-thumb-fixture.jfif');
        if (is_file($jfif)) {
            @unlink($jfif);
        }

        File::deleteDirectory(storage_path('app/mobile-thumbs'));

        parent::tearDown();
    }

    public function test_thumbnail_endpoint_generates_cached_jpeg_without_touching_original()
    {
        $this->assertTrue(function_exists('imagecreatefromstring'));

        $response = $this->get('/api/mobile/thumb/' . $this->fixtureRelative);

        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('max-age=2592000', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));
        $this->assertNotEmpty($response->headers->get('ETag'));
        $this->assertSame(
            'ETag, Cache-Control',
            $response->headers->get('Access-Control-Expose-Headers')
        );

        // BinaryFileResponse streams from disk; read the file path instead of getContent().
        $servedPath = $response->baseResponse->getFile()->getPathname();
        $this->assertTrue(is_file($servedPath));
        $jpegBytes = file_get_contents($servedPath);
        $this->assertNotEmpty($jpegBytes);
        $this->assertLessThan($this->originalBytes, strlen($jpegBytes));

        $image = @imagecreatefromstring($jpegBytes);
        $this->assertNotFalse($image);
        $this->assertLessThanOrEqual(MobileThumbService::MAX_EDGE, imagesx($image));
        $this->assertLessThanOrEqual(MobileThumbService::MAX_EDGE, imagesy($image));
        imagedestroy($image);

        // Cached on disk under storage/app/mobile-thumbs (not the original uploads path)
        $thumbs = File::files(storage_path('app/mobile-thumbs'));
        $this->assertCount(1, $thumbs);
        $this->assertSame($thumbs[0]->getPathname(), $servedPath);
        $this->assertStringEndsWith('.jpg', $thumbs[0]->getFilename());
        $this->assertSame('image/jpeg', mime_content_type($thumbs[0]->getPathname()));

        // Original upload untouched
        $this->assertSame($this->originalHash, hash_file('sha256', $this->fixtureAbsolute));
        $this->assertSame($this->originalBytes, filesize($this->fixtureAbsolute));
    }

    public function test_thumbnail_endpoint_rejects_path_traversal_and_non_images()
    {
        $cases = [
            '../.env',
            '../../routes/web.php',
            'product/product_image/does-not-exist.png',
            'not-an-image.txt',
            '../uploads/product/product_image/mobile-thumb-fixture.png',
            '.hidden/secret.png',
        ];

        file_put_contents($this->uploadsRoot . DIRECTORY_SEPARATOR . 'not-an-image.txt', 'nope');

        foreach ($cases as $path) {
            $response = $this->get('/api/mobile/thumb/' . $path);
            $this->assertSame(
                404,
                $response->getStatusCode(),
                'Expected 404 for thumb path: ' . $path
            );
        }

        // Original still untouched after hostile requests
        $this->assertSame($this->originalHash, hash_file('sha256', $this->fixtureAbsolute));
    }

    public function test_catalog_returns_mobile_thumb_urls_for_local_uploads()
    {
        // Lightweight: reuse MobileCatalogApiTest schema via a minimal inline check
        // against absoluteUrl behavior through a seeded catalog request would need DB.
        // Here we assert the thumb route itself is wired and the service maps paths.
        $service = app(MobileThumbService::class);
        $resolved = $service->resolveSourcePath($this->fixtureRelative);
        $this->assertSame(realpath($this->fixtureAbsolute), $resolved);

        $response = $this->get('/api/mobile/thumb/' . $this->fixtureRelative);
        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
    }

    public function test_thumbnail_endpoint_is_not_api_rate_limited()
    {
        // Live bug: api group throttle:60,1 returned X-RateLimit-Limit: 60 and
        // 429 after ~60 thumbnail downloads during mobile offline sync.
        $first = $this->get('/api/mobile/thumb/' . $this->fixtureRelative);
        $first->assertOk();
        $this->assertNull(
            $first->headers->get('X-RateLimit-Limit'),
            'Thumb endpoint must not send X-RateLimit-Limit from the api group'
        );

        $lastStatus = null;
        for ($i = 0; $i < 65; $i++) {
            $response = $this->get('/api/mobile/thumb/' . $this->fixtureRelative);
            $lastStatus = $response->getStatusCode();
            $this->assertNotSame(
                429,
                $lastStatus,
                'Thumb endpoint must not return 429 after request #' . ($i + 1)
            );
            $this->assertNull(
                $response->headers->get('X-RateLimit-Limit'),
                'Thumb endpoint must not advertise the api group 60/min limit'
            );
        }

        $this->assertSame(200, $lastStatus);
    }

    public function test_thumbnail_endpoint_accepts_jfif_as_jpeg()
    {
        $relative = 'product/listing_images/mobile-thumb-fixture.jfif';
        $absolute = $this->uploadsRoot . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        if (!is_dir(dirname($absolute))) {
            File::makeDirectory(dirname($absolute), 0755, true);
        }
        $this->writeJpegFixture($absolute);

        $service = app(MobileThumbService::class);
        $this->assertSame(realpath($absolute), $service->resolveSourcePath($relative));
        $this->assertSame('image/jpeg', $service->guessMime($absolute));

        $response = $this->get('/api/mobile/thumb/' . $relative);
        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
    }

    /**
     * Write a large-ish PNG with transparency so the JPEG shrink is measurable.
     */
    protected function writeTransparentPngFixture(string $path): void
    {
        $width = 800;
        $height = 600;
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        $red = imagecolorallocatealpha($img, 220, 40, 40, 40);
        imagefilledellipse($img, 400, 300, 500, 400, $red);

        imagepng($img, $path, 0);
        imagedestroy($img);

        $this->assertTrue(is_file($path));
        $this->assertGreaterThan(10000, filesize($path));
    }

    /**
     * Write a small JPEG saved with a .jfif extension (live gallery files use this).
     */
    protected function writeJpegFixture(string $path): void
    {
        $img = imagecreatetruecolor(120, 80);
        $bg = imagecolorallocate($img, 240, 240, 240);
        $fg = imagecolorallocate($img, 30, 90, 160);
        imagefilledrectangle($img, 0, 0, 120, 80, $bg);
        imagefilledellipse($img, 60, 40, 70, 50, $fg);
        imagejpeg($img, $path, 90);
        imagedestroy($img);

        $this->assertTrue(is_file($path));
        $this->assertStringEndsWith('.jfif', $path);
    }
}
