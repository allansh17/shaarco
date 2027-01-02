<?php

namespace Tests\Feature;

use App\Services\ImageOptimizeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImageOptimizeTest extends TestCase
{
    /** @var string */
    protected $uploadsRoot;

    /** @var string */
    protected $fixtureRelative = 'product/product_image/optimize-fixture.png';

    /** @var string */
    protected $fixtureAbsolute;

    /** @var string */
    protected $originalHash;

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

        $this->writeLargePngFixture($this->fixtureAbsolute);
        $this->originalHash = hash_file('sha256', $this->fixtureAbsolute);

        $this->cleanupOptimizedDir();
    }

    protected function tearDown(): void
    {
        if (is_file($this->fixtureAbsolute)) {
            @unlink($this->fixtureAbsolute);
        }
        $this->cleanupOptimizedDir();

        parent::tearDown();
    }

    public function test_optimizer_creates_webp_variants_without_touching_original()
    {
        $this->assertTrue(function_exists('imagecreatefromstring'));

        /** @var ImageOptimizeService $service */
        $service = app(ImageOptimizeService::class);
        $this->assertTrue($service->canProcess());

        $result = $service->optimizeRelative($this->fixtureRelative, false);

        $this->assertNotEmpty($result['generated']);
        $this->assertSame($this->originalHash, hash_file('sha256', $this->fixtureAbsolute));

        $thumb = $service->variantAbsolutePath($this->fixtureRelative, ImageOptimizeService::SIZE_THUMB);
        $large = $service->variantAbsolutePath($this->fixtureRelative, ImageOptimizeService::SIZE_LARGE);

        $this->assertNotNull($thumb);
        $this->assertNotNull($large);
        $this->assertTrue(is_file($thumb));
        $this->assertTrue(is_file($large));
        $this->assertLessThan(filesize($this->fixtureAbsolute), filesize($thumb));
        $this->assertLessThan(filesize($this->fixtureAbsolute), filesize($large));

        $thumbImg = @imagecreatefromstring(file_get_contents($thumb));
        $this->assertNotFalse($thumbImg);
        $this->assertLessThanOrEqual(ImageOptimizeService::SIZE_MAX_EDGE['thumb'], imagesx($thumbImg));
        $this->assertLessThanOrEqual(ImageOptimizeService::SIZE_MAX_EDGE['thumb'], imagesy($thumbImg));
        imagedestroy($thumbImg);
    }

    public function test_optimizer_is_idempotent()
    {
        /** @var ImageOptimizeService $service */
        $service = app(ImageOptimizeService::class);

        $first = $service->optimizeRelative($this->fixtureRelative, false);
        $this->assertNotEmpty($first['generated']);

        $second = $service->optimizeRelative($this->fixtureRelative, false);
        $this->assertEmpty($second['generated']);
        $this->assertNotEmpty($second['skipped']);
        $this->assertSame($this->originalHash, hash_file('sha256', $this->fixtureAbsolute));
    }

    public function test_url_helper_falls_back_to_original_when_variant_missing()
    {
        $url = optimized_upload_url($this->fixtureRelative, 'thumb');
        $this->assertSame(
            'https://shaar.ps/uploads/' . $this->fixtureRelative,
            $url
        );
    }

    public function test_url_helper_returns_variant_when_present()
    {
        /** @var ImageOptimizeService $service */
        $service = app(ImageOptimizeService::class);
        $service->optimizeRelative($this->fixtureRelative, false);

        $url = optimized_upload_url($this->fixtureRelative, 'thumb');
        $this->assertStringContainsString('/optimized/', $url);
        $this->assertStringContainsString('.thumb.', $url);
        $this->assertStringNotContainsString('optimize-fixture.png', $url);
    }

    public function test_artisan_command_optimizes_and_skips_on_rerun()
    {
        $exit = Artisan::call('images:optimize', [
            '--path' => 'product/product_image',
            '--limit' => 50,
        ]);
        $this->assertSame(0, $exit);
        $output = Artisan::output();
        $this->assertStringContainsString('generated=', $output);

        $exit2 = Artisan::call('images:optimize', [
            '--path' => 'product/product_image',
            '--limit' => 50,
        ]);
        $this->assertSame(0, $exit2);
        $this->assertStringContainsString('skipped=', Artisan::output());
        $this->assertSame($this->originalHash, hash_file('sha256', $this->fixtureAbsolute));
    }

    public function test_live_search_uses_optimized_or_original_product_image()
    {
        // No DB seed here — just ensure helper wiring stays callable from the controller class.
        $controller = app(\App\Http\Controllers\frontend\LiveSearchController::class);
        $method = new \ReflectionMethod($controller, 'productImageUrl');
        $method->setAccessible(true);

        $url = $method->invoke($controller, 'optimize-fixture.png');
        $this->assertStringContainsString('/uploads/product/product_image/', $url);
    }

    protected function cleanupOptimizedDir(): void
    {
        $dir = dirname($this->fixtureAbsolute) . DIRECTORY_SEPARATOR . 'optimized';
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
    }

    protected function writeLargePngFixture(string $path): void
    {
        $width = 1200;
        $height = 900;
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);
        $red = imagecolorallocatealpha($img, 220, 40, 40, 20);
        imagefilledellipse($img, 600, 450, 800, 600, $red);
        $blue = imagecolorallocatealpha($img, 40, 90, 200, 30);
        imagefilledrectangle($img, 100, 100, 1100, 800, $blue);
        imagepng($img, $path, 0);
        imagedestroy($img);
    }
}
