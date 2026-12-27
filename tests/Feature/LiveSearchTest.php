<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiveSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://shaar.ps']);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://shaar.ps');

        $this->createSchema();
        $this->seedProducts();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('products');

        parent::tearDown();
    }

    public function test_empty_query_returns_empty_items()
    {
        $response = $this->getJson('/search/suggest?q=');

        $response->assertOk()
            ->assertJson([
                'query' => '',
                'items' => [],
            ]);
    }

    public function test_one_character_query_returns_empty_items()
    {
        $response = $this->getJson('/search/suggest?q=H');

        $response->assertOk()
            ->assertJson([
                'query' => '',
                'items' => [],
            ]);
    }

    public function test_matches_english_name()
    {
        $response = $this->getJson('/search/suggest?q=Hammer');

        $response->assertOk();
        $items = $response->json('items');
        $this->assertNotEmpty($items);
        $this->assertSame('HTL3150S', $items[0]['code']);
        $this->assertSame('Hammer Tool', $items[0]['name']);
        $this->assertStringEndsWith('/productdetails/1', $items[0]['url']);
        $this->assertSame('45', $items[0]['price_display']);
        $this->assertTrue($items[0]['in_stock']);
    }

    public function test_matches_arabic_name()
    {
        $response = $this->getJson('/search/suggest?q=' . rawurlencode('مثقاب'));

        $response->assertOk();
        $items = $response->json('items');
        $this->assertCount(1, $items);
        $this->assertSame('TR30002', $items[0]['code']);
        $this->assertSame('مثقاب لاسلكي', $items[0]['name']);
    }

    public function test_exact_code_ranked_before_name_contains()
    {
        $response = $this->getJson('/search/suggest?q=CODE99');

        $response->assertOk();
        $items = $response->json('items');
        $this->assertGreaterThanOrEqual(2, count($items));
        $this->assertSame('CODE99', $items[0]['code']);
        $this->assertSame('Exact Code Widget', $items[0]['name']);
    }

    public function test_code_prefix_match_works()
    {
        $response = $this->getJson('/search/suggest?q=HL-22');

        $response->assertOk();
        $codes = collect($response->json('items'))->pluck('code')->all();
        $this->assertContains('HL-22J2', $codes);
    }

    public function test_result_limit_is_capped()
    {
        $response = $this->getJson('/search/suggest?q=Tool');

        $response->assertOk();
        $items = $response->json('items');
        $this->assertLessThanOrEqual(7, count($items));
        $this->assertGreaterThan(0, count($items));
    }

    public function test_inactive_products_are_excluded()
    {
        $response = $this->getJson('/search/suggest?q=Hidden');

        $response->assertOk();
        $this->assertSame([], $response->json('items'));
    }

    public function test_total_hint_url_points_at_product_list()
    {
        $response = $this->getJson('/search/suggest?q=Hammer');

        $response->assertOk();
        $this->assertStringEndsWith('/product-list?query=Hammer', $response->json('total_hint_url'));
    }

    public function test_out_of_stock_flag_is_returned()
    {
        $response = $this->getJson('/search/suggest?q=Blade');

        $response->assertOk();
        $item = collect($response->json('items'))->firstWhere('code', 'HL-22J2');
        $this->assertNotNull($item);
        $this->assertFalse($item['in_stock']);
    }

    public function test_live_search_translations_exist_in_english_and_arabic()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame("View all results for ':query'", $en['live_search_view_all']);
        $this->assertSame('No products found', $en['live_search_no_results']);
        $this->assertSame("عرض جميع نتائج ':query'", $ar['live_search_view_all']);
        $this->assertSame('لم يتم العثور على منتجات', $ar['live_search_no_results']);
    }

    public function test_storefront_layout_includes_live_search_assets()
    {
        $header = file_get_contents(resource_path('views/layouts/stc_product/header.blade.php'));

        $this->assertStringContainsString("asset('stc_css/live-search.css')", $header);
        $this->assertStringContainsString("asset('stc_css/js/live-search.js')", $header);
        $this->assertStringContainsString('ShaarcoLiveSearch', $header);
        $this->assertStringContainsString("route('search.suggest')", $header);
        $this->assertStringContainsString("__('shop.live_search_view_all')", $header);
        $this->assertStringContainsString("__('shop.live_search_no_results')", $header);
    }

    public function test_live_search_asset_files_exist()
    {
        $this->assertFileExists(public_path('stc_css/live-search.css'));
        $this->assertFileExists(public_path('stc_css/js/live-search.js'));
    }

    public function test_live_search_script_has_debounce_abort_and_cache()
    {
        $js = file_get_contents(public_path('stc_css/js/live-search.js'));

        $this->assertStringContainsString('DEBOUNCE_MS = 250', $js);
        $this->assertStringContainsString('AbortController', $js);
        $this->assertStringContainsString('sharedCache = new Map()', $js);
        $this->assertStringContainsString('ArrowDown', $js);
        $this->assertStringContainsString('ArrowUp', $js);
        $this->assertStringContainsString('Escape', $js);
        $this->assertStringContainsString('#search', $js);
        $this->assertStringContainsString('#searchBox1', $js);
    }

    public function test_live_search_css_supports_rtl()
    {
        $css = file_get_contents(public_path('stc_css/live-search.css'));

        $this->assertStringContainsString('inset-inline-start', $css);
        $this->assertStringContainsString('inset-inline-end', $css);
        $this->assertStringContainsString('html[dir="rtl"]', $css);
        $this->assertStringContainsString('IBM Plex Sans Arabic', $css);
    }

    protected function createSchema(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('status')->default('1');
            $table->string('stock_status')->default('1');
            $table->string('product_image')->nullable();
            $table->decimal('normal_price', 10, 2)->nullable();
            $table->decimal('loyal_price', 10, 2)->nullable();
            $table->decimal('wholesaler_price', 10, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function seedProducts(): void
    {
        $now = Carbon::parse('2026-12-27 12:00:00');

        $rows = [
            [
                'id' => 1,
                'name' => 'Hammer Tool',
                'code' => 'HTL3150S',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => 'hammer.png',
                'normal_price' => 45,
                'loyal_price' => 40,
                'wholesaler_price' => 35,
            ],
            [
                'id' => 2,
                'name' => 'مثقاب لاسلكي',
                'code' => 'TR30002',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => 'drill.png',
                'normal_price' => 120,
                'loyal_price' => 110,
                'wholesaler_price' => 100,
            ],
            [
                'id' => 3,
                'name' => 'Jigsaw Blade',
                'code' => 'HL-22J2',
                'status' => '1',
                'stock_status' => '0',
                'product_image' => null,
                'normal_price' => 12.5,
                'loyal_price' => 11,
                'wholesaler_price' => 10,
            ],
            [
                'id' => 4,
                'name' => 'Exact Code Widget',
                'code' => 'CODE99',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 99,
                'loyal_price' => 90,
                'wholesaler_price' => 80,
            ],
            [
                'id' => 5,
                'name' => 'Super CODE99 Compatible Tool',
                'code' => 'OTHER01',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 55,
                'loyal_price' => 50,
                'wholesaler_price' => 45,
            ],
            [
                'id' => 6,
                'name' => 'Hidden Inactive Tool',
                'code' => 'HIDE01',
                'status' => '0',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 10,
                'loyal_price' => 9,
                'wholesaler_price' => 8,
            ],
        ];

        // Extra "Tool" products to exercise the result cap.
        for ($i = 7; $i <= 16; $i++) {
            $rows[] = [
                'id' => $i,
                'name' => 'Utility Tool Variant ' . $i,
                'code' => 'TOOL' . $i,
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 20 + $i,
                'loyal_price' => 18 + $i,
                'wholesaler_price' => 15 + $i,
            ];
        }

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            $row['deleted_at'] = null;
        }
        unset($row);

        DB::table('products')->insert($rows);
    }
}
