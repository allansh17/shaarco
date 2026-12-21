<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileCatalogApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://shaar.ps']);

        $this->createCatalogSchema();
        $this->seedCatalogFixtures();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('product_listing_images');
        Schema::dropIfExists('category_brand');
        Schema::dropIfExists('products');
        Schema::dropIfExists('subcategory');
        Schema::dropIfExists('category');
        Schema::dropIfExists('brands');

        parent::tearDown();
    }

    public function test_catalog_endpoint_returns_expected_public_structure()
    {
        $response = $this->getJson('/api/mobile/catalog');

        $response->assertOk()
            ->assertJsonPath('version', '1')
            ->assertJsonStructure([
                'version',
                'generated_at',
                'catalog_hash',
                'brands' => [
                    ['id', 'name_en', 'name_ar', 'slug', 'logo_url'],
                ],
                'categories' => [
                    ['id', 'name_en', 'name_ar', 'slug', 'brand_id', 'image_url'],
                ],
                'subcategories' => [
                    ['id', 'name_en', 'name_ar', 'slug', 'category_id'],
                ],
                'products' => [
                    [
                        'id',
                        'slug',
                        'url',
                        'name_en',
                        'name_ar',
                        'short_description_en',
                        'short_description_ar',
                        'description_en',
                        'description_ar',
                        'sku',
                        'price',
                        'sale_price',
                        'in_stock',
                        'brand_id',
                        'category_id',
                        'subcategory_id',
                        'thumbnail_url',
                        'image_urls',
                        'updated_at',
                    ],
                ],
            ]);

        $payload = $response->json();

        $this->assertNotEmpty($payload['catalog_hash']);
        $this->assertSame($payload['catalog_hash'], $response->headers->get('ETag'));
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));

        $product = collect($payload['products'])->firstWhere('id', 1);
        $this->assertNotNull($product);
        $this->assertSame('https://shaar.ps/productdetails/1', $product['url']);
        $this->assertEquals(20, $product['price']);
        $this->assertNull($product['sale_price']);
        $this->assertTrue($product['in_stock']);
        $this->assertSame(
            'https://shaar.ps/api/mobile/thumb/product/product_image/thumb.png',
            $product['thumbnail_url']
        );
        $this->assertSame(
            ['https://shaar.ps/api/mobile/thumb/product/listing_images/gallery-1.jpg'],
            $product['image_urls']
        );

        $brand = collect($payload['brands'])->firstWhere('id', 1);
        $this->assertSame(
            'https://shaar.ps/api/mobile/thumb/Brands/brand-logo.png',
            $brand['logo_url']
        );

        $category = collect($payload['categories'])->firstWhere('id', 10);
        $this->assertSame(
            'https://shaar.ps/api/mobile/thumb/Category/category.png',
            $category['image_url']
        );

        // Wholesale / loyal / cost fields must never appear in the public payload.
        $encoded = json_encode($payload);
        $this->assertStringNotContainsString('wholesaler_price', $encoded);
        $this->assertStringNotContainsString('loyal_price', $encoded);
        $this->assertStringNotContainsString('cost', $encoded);
    }

    public function test_catalog_endpoint_returns_only_active_records()
    {
        $response = $this->getJson('/api/mobile/catalog');

        $response->assertOk();

        $payload = $response->json();

        $this->assertSame([1], collect($payload['brands'])->pluck('id')->all());
        $this->assertSame([10], collect($payload['categories'])->pluck('id')->all());
        $this->assertSame([100], collect($payload['subcategories'])->pluck('id')->all());
        $this->assertSame([1], collect($payload['products'])->pluck('id')->all());
    }

    public function test_catalog_endpoint_returns_304_when_etag_matches()
    {
        $first = $this->getJson('/api/mobile/catalog');
        $first->assertOk();

        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $second = $this->getJson('/api/mobile/catalog', [
            'If-None-Match' => $etag,
        ]);

        $second->assertStatus(304);
        $this->assertSame($etag, $second->headers->get('ETag'));
        $this->assertSame('', $second->getContent());
    }

    public function test_version_endpoint_returns_lightweight_payload()
    {
        $response = $this->getJson('/api/mobile/catalog/version');

        $response->assertOk()
            ->assertJsonPath('version', '1')
            ->assertJsonPath('product_count', 1)
            ->assertJsonStructure([
                'version',
                'catalog_hash',
                'generated_at',
                'product_count',
            ]);

        $this->assertArrayNotHasKey('products', $response->json());
        $this->assertSame($response->json('catalog_hash'), $response->headers->get('ETag'));
    }

    protected function createCatalogSchema(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subcategory', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->string('status')->default('1');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_brand', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('category_id');
            $table->unsignedInteger('brand_id');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->text('overview')->nullable();
            $table->text('full_description')->nullable();
            $table->string('code')->nullable();
            $table->decimal('normal_price', 12, 2)->nullable();
            $table->decimal('loyal_price', 12, 2)->nullable();
            $table->decimal('wholesaler_price', 12, 2)->nullable();
            $table->string('stock_status')->default('0');
            $table->string('status')->default('0');
            $table->string('brands')->nullable();
            $table->string('category_id')->nullable();
            $table->string('subcategory_id')->nullable();
            $table->string('product_image')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_listing_images', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('product_id');
            $table->string('list_image')->nullable();
            $table->timestamps();
        });
    }

    protected function seedCatalogFixtures(): void
    {
        $now = Carbon::parse('2026-03-20 12:00:00');

        DB::table('brands')->insert([
            [
                'id' => 1,
                'name' => 'Active Brand',
                'slug' => 'active-brand',
                'image' => 'brand-logo.png',
                'status' => '2',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 2,
                'name' => 'Inactive Brand',
                'slug' => 'inactive-brand',
                'image' => 'inactive.png',
                'status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ]);

        DB::table('category')->insert([
            [
                'id' => 10,
                'name' => 'Active Category',
                'slug' => 'active-category',
                'image' => 'category.png',
                'status' => '2',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 11,
                'name' => 'Inactive Category',
                'slug' => 'inactive-category',
                'image' => 'inactive-cat.png',
                'status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ]);

        DB::table('category_brand')->insert([
            'category_id' => 10,
            'brand_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('subcategory')->insert([
            [
                'id' => 100,
                'name' => 'Active Subcategory',
                'slug' => 'active-subcategory',
                'category_id' => 10,
                'status' => '2',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 101,
                'name' => 'Inactive Subcategory',
                'slug' => 'inactive-subcategory',
                'category_id' => 10,
                'status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ]);

        DB::table('products')->insert([
            [
                'id' => 1,
                'name' => 'Active Product',
                'slug' => 'active-product',
                'overview' => 'Short overview',
                'full_description' => 'Full description',
                'code' => 'SKU-1',
                'normal_price' => 20.00,
                'loyal_price' => 18.00,
                'wholesaler_price' => 15.00,
                'stock_status' => '1',
                'status' => '1',
                'brands' => '1',
                'category_id' => '10',
                'subcategory_id' => '100',
                'product_image' => 'thumb.png',
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 2,
                'name' => 'Inactive Product',
                'slug' => 'inactive-product',
                'overview' => 'Hidden overview',
                'full_description' => 'Hidden description',
                'code' => 'SKU-2',
                'normal_price' => 50.00,
                'loyal_price' => 40.00,
                'wholesaler_price' => 30.00,
                'stock_status' => '1',
                'status' => '0',
                'brands' => '1',
                'category_id' => '10',
                'subcategory_id' => '100',
                'product_image' => 'hidden.png',
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ]);

        DB::table('product_listing_images')->insert([
            [
                'product_id' => 1,
                'list_image' => 'gallery-1.jpg',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_id' => 1,
                'list_image' => 'clip.mp4',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
