<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NozzleFinderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://shaar.ps']);
        \Illuminate\Support\Facades\URL::forceRootUrl('https://shaar.ps');

        $this->createSchema();
        $this->seedBaseData();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');
        Schema::dropIfExists('customers');

        parent::tearDown();
    }

    public function test_nozzle_finder_page_returns_200_in_english()
    {
        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertSee('High-Pressure Nozzle Finder', false);
        $response->assertSee('id="nozzleFinder"', false);
        $response->assertSee('id="nfCalculator"', false);
        $response->assertSee('data-nf-preset', false);
        $response->assertSee('data-nf-angle="25"', false);
        $response->assertSee('data-nf="whatsapp"', false);
        $response->assertSee('wa.me/970592340012', false);
        $response->assertSee('Order this nozzle on WhatsApp', false);
        $response->assertSee('200 Bar · 15 L/min', false);
        $response->assertSee('ShaarcoNozzleFinder', false);
    }

    public function test_nozzle_finder_page_returns_200_in_arabic()
    {
        $response = $this->withSession(['locale' => 'ar'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertSee('حاسبة ومحدّد فونيات الضغط العالي', false);
        $response->assertSee('حاسبة الفونيات', false);
        $response->assertSee('اطلب هذه الفونية عبر واتساب', false);
        $response->assertSee('id="nozzleFinder"', false);
        $response->assertSee('data-nf-angle="0"', false);
        $response->assertSee('data-nf-angle="65"', false);
        $response->assertSee('wa.me/970592340012', false);
    }

    public function test_storefront_navigation_and_footer_include_nozzle_finder_link()
    {
        $header = file_get_contents(resource_path('views/layouts/stc_product/header.blade.php'));
        $footer = file_get_contents(resource_path('views/layouts/stc_product/footer.blade.php'));

        $this->assertStringContainsString("route('nozzle.finder')", $header);
        $this->assertStringContainsString("__('shop.nozzle_finder_nav')", $header);
        $this->assertStringContainsString("route('nozzle.finder')", $footer);
        $this->assertStringContainsString("__('shop.nozzle_finder_nav')", $footer);
    }

    public function test_nozzle_finder_translations_exist_in_english_and_arabic()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame('Nozzle Finder', $en['nozzle_finder_nav']);
        $this->assertSame('حاسبة الفونيات', $ar['nozzle_finder_nav']);
        $this->assertSame('Order this nozzle on WhatsApp', $en['nozzle_finder_order_whatsapp']);
        $this->assertSame('اطلب هذه الفونية عبر واتساب', $ar['nozzle_finder_order_whatsapp']);
        $this->assertArrayHasKey('nozzle_finder_angle_25_name', $en);
        $this->assertArrayHasKey('nozzle_finder_angle_25_name', $ar);
    }

    public function test_nozzle_finder_assets_exist_and_support_rtl()
    {
        $this->assertFileExists(public_path('stc_css/nozzle-finder.css'));
        $this->assertFileExists(public_path('stc_css/js/nozzle-finder.js'));

        $css = file_get_contents(public_path('stc_css/nozzle-finder.css'));
        $js = file_get_contents(public_path('stc_css/js/nozzle-finder.js'));

        $this->assertStringContainsString('html[dir="rtl"]', $css);
        $this->assertStringContainsString('IBM Plex Sans Arabic', $css);
        $this->assertStringContainsString('Math.sqrt(4000 / psi)', $js);
        $this->assertStringContainsString('4000 * Math.pow(gpm / stdSize, 2)', $js);
        $this->assertStringContainsString('(bar * lpm) / 510', $js);
        $this->assertStringContainsString('wa.me/', $js);
        $this->assertStringContainsString('970592340012', $js);
    }

    public function test_named_routes_are_registered()
    {
        $this->assertSame('https://shaar.ps/nozzle-finder', route('nozzle.finder'));
        $this->assertSame('https://shaar.ps/nozzle-finder/products', route('nozzle.finder.products'));
    }

    public function test_products_endpoint_returns_json_and_prefers_exact_size_match()
    {
        $this->seedNozzleProducts();

        $response = $this->getJson('/nozzle-finder/products?size=045&code=25045');

        $response->assertOk();
        $response->assertJsonPath('size', '045');
        $response->assertJsonPath('code', '25045');

        $items = $response->json('items');
        $this->assertNotEmpty($items);
        $this->assertSame('NZ-25045', $items[0]['code']);
        $this->assertSame('Green Nozzle 25045', $items[0]['name']);
        $this->assertSame('85', $items[0]['price_display']);
        $this->assertStringContainsString('wa.me/970592340012', $items[0]['whatsapp_url']);
        $this->assertStringEndsWith('/productdetails/10', $items[0]['url']);
    }

    public function test_products_endpoint_falls_back_to_keyword_matches()
    {
        $this->seedNozzleProducts();

        $response = $this->getJson('/nozzle-finder/products?size=999&code=99999');

        $response->assertOk();
        $items = $response->json('items');
        $codes = collect($items)->pluck('code')->all();

        $this->assertContains('PW-100', $codes);
        $this->assertContains('فونية-عمومي', $codes);
        $this->assertNotContains('HIDDEN-NOZ', $codes);
        $this->assertNotContains('HAMMER-1', $codes);
    }

    public function test_products_endpoint_respects_loyal_pricing_tier()
    {
        $this->seedNozzleProducts();
        $this->seedCustomer('loyal');

        $customer = \App\Models\Customer::find(1);
        $response = $this->actingAs($customer, 'local')
            ->getJson('/nozzle-finder/products?size=045&code=25045');

        $response->assertOk();
        $item = collect($response->json('items'))->firstWhere('code', 'NZ-25045');
        $this->assertNotNull($item);
        $this->assertSame('75', $item['price_display']);
    }

    public function test_products_endpoint_respects_wholesaler_pricing_tier()
    {
        $this->seedNozzleProducts();
        $this->seedCustomer('wholesaler');

        $customer = \App\Models\Customer::find(1);
        $response = $this->actingAs($customer, 'local')
            ->getJson('/nozzle-finder/products?size=045&code=25045');

        $response->assertOk();
        $item = collect($response->json('items'))->firstWhere('code', 'NZ-25045');
        $this->assertNotNull($item);
        $this->assertSame('65', $item['price_display']);
    }

    public function test_page_renders_matching_products_section()
    {
        $this->seedNozzleProducts();

        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertSee('Matching ShaarCo products', false);
        $response->assertSee('Green Nozzle 25045', false);
        $response->assertSee('nfProductGrid', false);
    }

    protected function createSchema(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');
        Schema::dropIfExists('customers');

        Schema::create('brands', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('status')->default('2');
            $table->string('image')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('setting_company', function (Blueprint $table) {
            $table->increments('id');
            $table->string('company_name')->nullable();
            $table->string('company_logo')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('twitter')->nullable();
            $table->string('linkedin')->nullable();
            $table->timestamps();
        });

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

        Schema::create('customers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function seedBaseData(): void
    {
        $now = Carbon::parse('2026-12-27 12:00:00');

        DB::table('setting_company')->insert([
            'id' => 1,
            'company_name' => 'ShaarCo Test',
            'company_logo' => null,
            'phone' => null,
            'email' => null,
            'facebook' => '#',
            'instagram' => '#',
            'twitter' => '#',
            'linkedin' => '#',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('brands')->insert([
            'id' => 1,
            'name' => 'Test Brand',
            'status' => '2',
            'image' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    protected function seedNozzleProducts(): void
    {
        $now = Carbon::parse('2026-12-27 12:00:00');

        $rows = [
            [
                'id' => 10,
                'name' => 'Green Nozzle 25045',
                'code' => 'NZ-25045',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => 'noz.png',
                'normal_price' => 85,
                'loyal_price' => 75,
                'wholesaler_price' => 65,
            ],
            [
                'id' => 11,
                'name' => 'Pressure Washer Gun',
                'code' => 'PW-100',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 120,
                'loyal_price' => 110,
                'wholesaler_price' => 95,
            ],
            [
                'id' => 12,
                'name' => 'فونية غسيل عامة',
                'code' => 'فونية-عمومي',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 40,
                'loyal_price' => 35,
                'wholesaler_price' => 30,
            ],
            [
                'id' => 13,
                'name' => 'Hidden Nozzle',
                'code' => 'HIDDEN-NOZ',
                'status' => '2',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 10,
                'loyal_price' => 9,
                'wholesaler_price' => 8,
            ],
            [
                'id' => 14,
                'name' => 'Hammer Tool',
                'code' => 'HAMMER-1',
                'status' => '1',
                'stock_status' => '1',
                'product_image' => null,
                'normal_price' => 50,
                'loyal_price' => 45,
                'wholesaler_price' => 40,
            ],
        ];

        foreach ($rows as $row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            $row['deleted_at'] = null;
            DB::table('products')->insert($row);
        }
    }

    protected function seedCustomer(string $userType): void
    {
        $now = Carbon::parse('2026-12-27 12:00:00');

        DB::table('customers')->insert([
            'id' => 1,
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'phone' => '0599123456',
            'password' => bcrypt('secret12'),
            'user_type' => $userType,
            'status' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
