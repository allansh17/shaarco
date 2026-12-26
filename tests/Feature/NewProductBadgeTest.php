<?php

namespace Tests\Feature;

use Tests\TestCase;

class NewProductBadgeTest extends TestCase
{
    public function test_shop_translations_include_new_badge()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame('NEW', $en['badge_new']);
        $this->assertSame('جديد', $ar['badge_new']);
        $this->assertArrayHasKey('out_of_stock', $en);
        $this->assertArrayHasKey('out_of_stock', $ar);
    }

    public function test_new_badge_partial_renders_for_new_in_stock_product()
    {
        $product = (object) [
            'new_products' => 'yes',
            'stock_status' => '1',
        ];

        $html = view('stc_products.partials.new-badge', compact('product'))->render();

        $this->assertStringContainsString('product-new-badge', $html);
        $this->assertStringNotContainsString('product-new-badge--opposite', $html);
        $this->assertStringContainsString(__('shop.badge_new'), $html);
    }

    public function test_new_badge_moves_when_product_is_out_of_stock()
    {
        $product = (object) [
            'new_products' => 'yes',
            'stock_status' => '0',
        ];

        $html = view('stc_products.partials.new-badge', compact('product'))->render();

        $this->assertStringContainsString('product-new-badge', $html);
        $this->assertStringContainsString('product-new-badge--opposite', $html);
    }

    public function test_new_badge_hidden_when_product_is_not_new()
    {
        $product = (object) [
            'new_products' => 'no',
            'stock_status' => '1',
        ];

        $html = view('stc_products.partials.new-badge', compact('product'))->render();

        $this->assertSame('', trim($html));
    }
}
