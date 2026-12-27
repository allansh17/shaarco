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
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');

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

    public function test_page_does_not_render_matching_products_section()
    {
        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertDontSee('Matching ShaarCo products', false);
        $response->assertDontSee('nfProductGrid', false);
        $response->assertDontSee('nfProductsHeading', false);
        $response->assertDontSee('nf-products', false);
        $response->assertDontSee('productsUrl', false);
        $response->assertDontSee('nozzle.finder.products', false);
    }

    public function test_products_endpoint_is_removed()
    {
        $response = $this->get('/nozzle-finder/products');

        $response->assertNotFound();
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
        $this->assertArrayNotHasKey('nozzle_finder_products', $en);
        $this->assertArrayNotHasKey('nozzle_finder_products', $ar);
        $this->assertArrayNotHasKey('nozzle_finder_no_image', $en);
        $this->assertArrayNotHasKey('nozzle_finder_no_image', $ar);
    }

    public function test_nozzle_finder_assets_exist_and_support_rtl()
    {
        $this->assertFileExists(public_path('stc_css/nozzle-finder.css'));
        $this->assertFileExists(public_path('stc_css/js/nozzle-finder.js'));

        $css = file_get_contents(public_path('stc_css/nozzle-finder.css'));
        $js = file_get_contents(public_path('stc_css/js/nozzle-finder.js'));

        $this->assertStringContainsString('html[dir="rtl"]', $css);
        $this->assertStringContainsString('IBM Plex Sans Arabic', $css);
        $this->assertStringContainsString('.nf-ltr', $css);
        $this->assertStringContainsString('unicode-bidi: isolate', $css);
        $this->assertStringContainsString('direction: ltr', $css);
        $this->assertStringNotContainsString('.nf-products', $css);
        $this->assertStringNotContainsString('.nf-product-card', $css);
        $this->assertStringContainsString('Math.sqrt(4000 / psi)', $js);
        $this->assertStringContainsString('4000 * Math.pow(gpm / stdSize, 2)', $js);
        $this->assertStringContainsString('(bar * lpm) / 510', $js);
        $this->assertStringContainsString('wa.me/', $js);
        $this->assertStringContainsString('970592340012', $js);
        $this->assertStringContainsString('function ltrSpan', $js);
        $this->assertStringContainsString('nf-ltr', $js);
        $this->assertStringContainsString('dir="ltr"', $js);
        $this->assertStringContainsString('updateAngleCaption', $js);
        $this->assertStringContainsString('powerShort', $js);
        $this->assertStringNotContainsString('productsUrl', $js);
        $this->assertStringNotContainsString('fetchProducts', $js);
        $this->assertStringNotContainsString('nfProductGrid', $js);
    }

    public function test_mobile_compact_layout_markup_and_css()
    {
        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertSee('id="nfMobileLive"', false);
        $response->assertSee('class="nf-mobile-live"', false);
        $response->assertSee('data-nf-out="stamp"', false);
        $response->assertSee('data-nf-out="powerShort"', false);
        $response->assertSee('id="nfAngleCaption"', false);
        $response->assertSee('data-nf-out="angleCaption"', false);
        $response->assertSee('data-nf-angle-desc=', false);
        $response->assertSee('class="nf-angle-caption"', false);

        $css = file_get_contents(public_path('stc_css/nozzle-finder.css'));
        $this->assertStringContainsString('@media (max-width: 767px)', $css);
        $this->assertStringContainsString('.nf-mobile-live', $css);
        $this->assertStringContainsString('grid-template-columns: 1fr 1fr', $css);
        $this->assertStringContainsString('repeat(5, minmax(0, 1fr))', $css);
        $this->assertStringContainsString('.nf-angle-caption', $css);
        $this->assertStringContainsString('.nf-result .nf-hero-code', $css);
        $this->assertStringContainsString('padding: 7px 4px', $css);
        $this->assertStringContainsString('width: 18px', $css);
        $this->assertStringContainsString('font-size: 1.2rem', $css);
        $this->assertStringContainsString('padding: 12px', $css);
        $this->assertStringContainsString('gap: 12px', $css);

        // Keep the old 2-column phone angle stack removed.
        $this->assertDoesNotMatchRegularExpression(
            '/@media \(max-width:\s*575px\)\s*\{\s*\.nf-angles\s*\{\s*grid-template-columns:\s*repeat\(2/',
            $css
        );
    }

    public function test_page_isolates_numeric_readouts_for_rtl_bidi()
    {
        $response = $this->withSession(['locale' => 'ar'])->get('/nozzle-finder');

        $response->assertOk();
        $response->assertSee('class="nf-ltr"', false);
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('nf-hero-value nf-ltr" dir="ltr"', false);
        $response->assertSee('nf-stat-value nf-ltr" dir="ltr" data-nf-out="orifice"', false);
        $response->assertSee('nf-compare-pressure nf-ltr" dir="ltr"', false);
        $response->assertSee('nf-power-value nf-ltr" dir="ltr"', false);
        $response->assertSee('nf-angle-deg nf-ltr" dir="ltr"', false);
        $response->assertSee('<span class="nf-ltr" dir="ltr">200 Bar · 15 L/min</span>', false);
        $response->assertSee('<span class="nf-ltr" dir="ltr">#045</span>', false);

        $css = file_get_contents(public_path('stc_css/nozzle-finder.css'));
        $this->assertMatchesRegularExpression(
            '/\.nf-ltr\s*\{[^}]*direction:\s*ltr;[^}]*unicode-bidi:\s*isolate;/s',
            $css
        );
    }

    public function test_named_route_is_registered_without_products_endpoint()
    {
        $this->assertSame('https://shaar.ps/nozzle-finder', route('nozzle.finder'));

        $routes = collect(\Illuminate\Support\Facades\Route::getRoutes())->map(function ($route) {
            return $route->getName();
        })->filter()->all();

        $this->assertContains('nozzle.finder', $routes);
        $this->assertNotContains('nozzle.finder.products', $routes);
    }

    public function test_controller_has_no_product_matching_dead_code()
    {
        $controller = file_get_contents(app_path('Http/Controllers/frontend/NozzleFinderController.php'));

        $this->assertStringContainsString('function index', $controller);
        $this->assertStringNotContainsString('function products', $controller);
        $this->assertStringNotContainsString('matchProducts', $controller);
        $this->assertStringNotContainsString('MATCH_KEYWORDS', $controller);
        $this->assertStringNotContainsString('resolveStorefrontPrice', $controller);
        $this->assertStringContainsString('STORE_WHATSAPP', $controller);
        $this->assertStringContainsString('970592340012', $controller);
    }

    protected function createSchema(): void
    {
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');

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
}
