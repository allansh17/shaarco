<?php

namespace Tests\Feature;

use Tests\TestCase;

class WaterEffectsTest extends TestCase
{
    public function test_replay_and_exit_wash_translations_exist_in_english_and_arabic()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame('Replay wash', $en['replay_wash']);
        $this->assertSame('Exit wash', $en['exit_wash']);
        $this->assertSame('إعادة الغسيل', $ar['replay_wash']);
        $this->assertSame('إنهاء الغسيل', $ar['exit_wash']);
    }

    public function test_water_effect_asset_files_exist()
    {
        $this->assertFileExists(public_path('stc_css/water-effects.css'));
        $this->assertFileExists(public_path('stc_css/js/pressure-wash-sweep.js'));
        $this->assertFileExists(public_path('stc_css/js/water-ripple.js'));
    }

    public function test_storefront_layout_references_water_effect_assets()
    {
        $header = file_get_contents(resource_path('views/layouts/stc_product/header.blade.php'));

        $this->assertStringContainsString("asset('stc_css/water-effects.css')", $header);
        $this->assertStringContainsString("asset('stc_css/js/water-ripple.js')", $header);
    }

    public function test_homepage_includes_pressure_wash_markup_and_script()
    {
        $index = file_get_contents(resource_path('views/stc_products/index.blade.php'));

        $this->assertStringContainsString('id="shaarcoPressureWashHero"', $index);
        $this->assertStringContainsString('pressure-wash-host', $index);
        $this->assertStringContainsString('pressure-wash-layer', $index);
        $this->assertStringContainsString('pressure-wash-canvas', $index);
        $this->assertStringContainsString('pressure-wash-replay', $index);
        $this->assertStringContainsString("__('shop.replay_wash')", $index);
        $this->assertStringContainsString("__('shop.exit_wash')", $index);
        $this->assertStringContainsString('data-label-replay', $index);
        $this->assertStringContainsString('data-label-exit', $index);
        $this->assertStringContainsString("asset('stc_css/js/pressure-wash-sweep.js')", $index);
    }

    public function test_arabic_and_english_locales_resolve_wash_labels()
    {
        app()->setLocale('en');
        $this->assertSame('Replay wash', __('shop.replay_wash'));
        $this->assertSame('Exit wash', __('shop.exit_wash'));

        app()->setLocale('ar');
        $this->assertSame('إعادة الغسيل', __('shop.replay_wash'));
        $this->assertSame('إنهاء الغسيل', __('shop.exit_wash'));
    }

    public function test_pressure_wash_script_supports_smooth_touch_and_exit_mode()
    {
        $js = file_get_contents(public_path('stc_css/js/pressure-wash-sweep.js'));
        $css = file_get_contents(public_path('stc_css/water-effects.css'));

        $this->assertStringContainsString("prefers-reduced-motion: reduce", $js);
        $this->assertStringContainsString('cancelAnimationFrame', $js);
        $this->assertStringContainsString('destination-out', $js);
        $this->assertStringContainsString('eraseFanSegment', $js);
        $this->assertStringContainsString('ERASE_STEP_PX', $js);
        $this->assertStringContainsString('preventDefault', $js);
        $this->assertStringContainsString('stopPropagation', $js);
        $this->assertStringContainsString('setPointerCapture', $js);
        $this->assertStringContainsString('exitWash', $js);
        $this->assertStringContainsString('pauseHeroCarousel', $js);
        $this->assertStringContainsString('passive: false', $js);

        $this->assertStringContainsString('pointer-events: none', $css);
        $this->assertStringContainsString('touch-action: none', $css);
        $this->assertStringContainsString('user-select: none', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('html[dir="rtl"] .pressure-wash-replay', $css);
        $this->assertStringContainsString('.pressure-wash-replay.is-exit', $css);
        $this->assertStringContainsString('z-index: 40', $css);
    }

    public function test_water_ripple_script_uses_event_delegation()
    {
        $js = file_get_contents(public_path('stc_css/js/water-ripple.js'));
        $css = file_get_contents(public_path('stc_css/water-effects.css'));

        $this->assertStringContainsString('pointerdown', $js);
        $this->assertStringContainsString('btn-add-to-cart', $js);
        $this->assertStringContainsString('shaarco-water-ripple', $js);
        $this->assertStringContainsString("prefers-reduced-motion: reduce", $js);
        $this->assertStringContainsString('rgba(186, 230, 253, 0.65)', $css);
        $this->assertStringContainsString('rgba(14, 165, 233, 0.3)', $css);
    }
}
