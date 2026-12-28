<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AppStoreBadgesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'https://shaar.ps',
            'mobile_app.play_store_url' => '',
            'mobile_app.app_store_url' => '',
            'mobile_app.package_name' => 'ps.shaar.app',
        ]);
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

    public function test_config_and_env_example_expose_store_urls()
    {
        $this->assertFileExists(config_path('mobile_app.php'));
        $config = include config_path('mobile_app.php');
        $this->assertArrayHasKey('play_store_url', $config);
        $this->assertArrayHasKey('app_store_url', $config);
        $this->assertSame('ps.shaar.app', $config['package_name']);

        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertStringContainsString('PLAY_STORE_URL=', $envExample);
        $this->assertStringContainsString('APP_STORE_URL=', $envExample);
    }

    public function test_translations_exist_in_english_and_arabic()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame('Get the ShaarCo App', $en['get_the_app']);
        $this->assertSame('Coming Soon', $en['coming_soon']);
        $this->assertSame('GET IT ON', $en['play_store_badge_line1']);
        $this->assertSame('Google Play', $en['play_store_badge_line2']);
        $this->assertSame('Download on the', $en['app_store_badge_line1']);
        $this->assertSame('App Store', $en['app_store_badge_line2']);
        $this->assertSame('ShaarCo App', $en['install_banner_title']);
        $this->assertSame('Install', $en['install_banner_cta']);

        $this->assertSame('حمّل تطبيق شعاركو', $ar['get_the_app']);
        $this->assertSame('قريباً', $ar['coming_soon']);
        $this->assertSame('احصل عليه من', $ar['play_store_badge_line1']);
        $this->assertSame('Google Play', $ar['play_store_badge_line2']);
        $this->assertSame('حمّله من', $ar['app_store_badge_line1']);
        $this->assertSame('App Store', $ar['app_store_badge_line2']);
        $this->assertSame('تطبيق شعاركو', $ar['install_banner_title']);
        $this->assertSame('تحميل', $ar['install_banner_cta']);
    }

    public function test_assets_exist_and_support_rtl_and_in_app_hide()
    {
        $this->assertFileExists(public_path('stc_css/app-store-badges.css'));
        $this->assertFileExists(public_path('stc_css/js/app-store-badges.js'));

        $css = file_get_contents(public_path('stc_css/app-store-badges.css'));
        $js = file_get_contents(public_path('stc_css/js/app-store-badges.js'));

        $this->assertStringContainsString('data-hide-in-app', $css);
        $this->assertStringContainsString('html.shaarco-android-app', $css);
        $this->assertStringContainsString('html[dir="rtl"]', $css);
        $this->assertStringContainsString('min-width: 768px', $css);

        // Slim top bar (never a fixed bottom overlay covering navbar/content).
        $this->assertStringContainsString('position: relative', $css);
        $this->assertStringContainsString('safe-area-inset-top', $css);
        $this->assertStringContainsString('border-bottom: 1px solid rgba(255, 255, 255, 0.1)', $css);
        $this->assertStringContainsString('z-index: 1035', $css);
        $this->assertStringNotContainsString('bottom: 0', $css);
        $this->assertStringNotContainsString('position: fixed', $css);
        $this->assertStringNotContainsString('safe-area-inset-bottom', $css);

        $this->assertStringContainsString('ShaarCoApp', $js);
        $this->assertStringContainsString('ShaarCoAndroid', $js);
        $this->assertStringContainsString('ps\\.shaar\\.app', $js);
        $this->assertStringContainsString('localStorage', $js);
        $this->assertStringContainsString('data-hide-in-app', $js);

        // Hamburger menu top offset tracks the visible install banner height.
        $this->assertStringContainsString('--shaarco-install-banner-h', $css);
        $this->assertStringContainsString('var(--shaarco-install-banner-h, 0px)', $css);
        $this->assertStringContainsString('calc(102px + var(--shaarco-install-banner-h, 0px))', $css);
        $this->assertStringContainsString('calc(96px + var(--shaarco-install-banner-h, 0px))', $css);
        $this->assertStringContainsString('--shaarco-install-banner-h', $js);
        $this->assertStringContainsString('setProperty', $js);
        $this->assertStringContainsString('offsetHeight', $js);
        $this->assertStringContainsString('resize', $js);
        $this->assertStringContainsString('clearBannerHeightVar', $js);
        $this->assertStringContainsString('syncBannerHeightVar', $js);
    }

    public function test_footer_shows_coming_soon_badges_and_hides_banner_when_urls_empty()
    {
        config([
            'mobile_app.play_store_url' => '',
            'mobile_app.app_store_url' => '',
        ]);

        $en = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');
        $en->assertOk();
        $en->assertSee('Get the ShaarCo App', false);
        $en->assertSee('Google Play', false);
        $en->assertSee('App Store', false);
        $en->assertSee('Coming Soon', false);
        $en->assertSee('shaarco-store-badge--play', false);
        $en->assertSee('shaarco-store-badge--apple', false);
        $en->assertSee('is-soon', false);
        $en->assertDontSee('shaarcoInstallBanner', false);
        $en->assertDontSee('data-shaarco-install-banner', false);
        $en->assertDontSee('href="https://play.google.com', false);

        $ar = $this->withSession(['locale' => 'ar'])->get('/nozzle-finder');
        $ar->assertOk();
        $ar->assertSee('حمّل تطبيق شعاركو', false);
        $ar->assertSee('قريباً', false);
        $ar->assertSee('احصل عليه من', false);
        $ar->assertSee('حمّله من', false);
        $ar->assertSee('Google Play', false);
        $ar->assertSee('App Store', false);
        $ar->assertDontSee('shaarcoInstallBanner', false);
    }

    public function test_play_store_url_makes_google_play_live_and_renders_install_banner()
    {
        $playUrl = 'https://play.google.com/store/apps/details?id=ps.shaar.app';

        config([
            'mobile_app.play_store_url' => $playUrl,
            'mobile_app.app_store_url' => '',
        ]);

        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');
        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringContainsString('href="' . $playUrl . '"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('shaarco-store-badge--play is-live', $html);
        $this->assertStringContainsString('shaarco-store-badge--apple is-soon', $html);
        $this->assertStringContainsString('Coming Soon', $html);
        $this->assertStringContainsString('id="shaarcoInstallBanner"', $html);
        $this->assertStringContainsString('data-play-url="' . $playUrl . '"', $html);
        $this->assertStringContainsString('data-app-store-url=""', $html);
        $this->assertStringContainsString('ShaarCo App', $html);
        $this->assertStringContainsString('Install', $html);
    }

    public function test_both_store_urls_make_both_badges_live_links()
    {
        $playUrl = 'https://play.google.com/store/apps/details?id=ps.shaar.app';
        $appStoreUrl = 'https://apps.apple.com/app/id000000000';

        config([
            'mobile_app.play_store_url' => $playUrl,
            'mobile_app.app_store_url' => $appStoreUrl,
        ]);

        $response = $this->withSession(['locale' => 'en'])->get('/nozzle-finder');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('href="' . $playUrl . '"', $html);
        $this->assertStringContainsString('href="' . $appStoreUrl . '"', $html);
        $this->assertStringContainsString('shaarco-store-badge--play is-live', $html);
        $this->assertStringContainsString('shaarco-store-badge--apple is-live', $html);
        $this->assertStringNotContainsString('shaarco-store-badge--play is-soon', $html);
        $this->assertStringNotContainsString('shaarco-store-badge--apple is-soon', $html);
        $this->assertStringContainsString('id="shaarcoInstallBanner"', $html);
        $this->assertStringContainsString('data-app-store-url="' . $appStoreUrl . '"', $html);
    }

    public function test_android_app_user_agent_hides_download_blocks()
    {
        config([
            'mobile_app.play_store_url' => 'https://play.google.com/store/apps/details?id=ps.shaar.app',
            'mobile_app.app_store_url' => 'https://apps.apple.com/app/id000000000',
        ]);

        $ua = 'Mozilla/5.0 (Linux; Android 13; Pixel 6; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/120.0.0.0 Mobile Safari/537.36 ShaarCo/1.0.15 ps.shaar.app';

        $response = $this->withSession(['locale' => 'en'])
            ->withHeaders(['User-Agent' => $ua])
            ->get('/nozzle-finder');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('class="shaarco-android-app"', $html);
        $this->assertStringNotContainsString('data-shaarco-app-downloads', $html);
        $this->assertStringNotContainsString('shaarcoInstallBanner', $html);
        $this->assertStringNotContainsString('Get the ShaarCo App', $html);
    }

    public function test_android_x_requested_with_package_hides_download_blocks()
    {
        config([
            'mobile_app.play_store_url' => 'https://play.google.com/store/apps/details?id=ps.shaar.app',
            'mobile_app.app_store_url' => '',
        ]);

        $response = $this->withSession(['locale' => 'en'])
            ->withHeaders(['X-Requested-With' => 'ps.shaar.app'])
            ->get('/nozzle-finder');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('class="shaarco-android-app"', $html);
        $this->assertStringNotContainsString('data-shaarco-app-downloads', $html);
        $this->assertStringNotContainsString('shaarcoInstallBanner', $html);
    }

    public function test_helper_detects_android_app_signals()
    {
        $browser = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'Mozilla/5.0 (Linux; Android 13) Chrome/120.0.0.0 Mobile Safari/537.36',
        ]);
        $this->assertFalse(shaarco_is_android_app($browser));

        $appUa = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'HTTP_USER_AGENT' => 'ShaarCo/1.0.15 Android',
        ]);
        $this->assertTrue(shaarco_is_android_app($appUa));

        $appHeader = \Illuminate\Http\Request::create('/', 'GET', [], [], [], [
            'HTTP_X_REQUESTED_WITH' => 'ps.shaar.app',
            'HTTP_USER_AGENT' => 'Mozilla/5.0',
        ]);
        $this->assertTrue(shaarco_is_android_app($appHeader));
    }

    public function test_layout_references_badge_assets()
    {
        $header = file_get_contents(resource_path('views/layouts/stc_product/header.blade.php'));
        $footer = file_get_contents(resource_path('views/layouts/stc_product/footer.blade.php'));

        $this->assertStringContainsString("asset('stc_css/app-store-badges.css')", $header);
        $this->assertStringContainsString("asset('stc_css/js/app-store-badges.js')", $header);
        $this->assertStringContainsString('mobile-install-banner', $header);
        $this->assertStringContainsString('app-store-badges', $footer);
        $this->assertStringContainsString('shaarco_is_android_app', $footer);

        // Banner must be the first content after <body>, above the storefront header/navbar.
        $bodyPos = strpos($header, '<body>');
        $bannerPos = strpos($header, "@include('layouts.stc_product.partials.mobile-install-banner')");
        $headerTagPos = strpos($header, '<header>');
        $this->assertNotFalse($bodyPos);
        $this->assertNotFalse($bannerPos);
        $this->assertNotFalse($headerTagPos);
        $this->assertGreaterThan($bodyPos, $bannerPos);
        $this->assertGreaterThan($bannerPos, $headerTagPos);
        $this->assertSame(1, substr_count($header, "@include('layouts.stc_product.partials.mobile-install-banner')"));
    }

    protected function createSchema(): void
    {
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
        $now = Carbon::parse('2026-12-28 12:00:00');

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
