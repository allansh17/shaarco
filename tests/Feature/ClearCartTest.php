<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClearCartTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createCustomerSchema();
        $this->createCartSchema();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('cart');
        Schema::dropIfExists('customers');
        parent::tearDown();
    }

    public function test_shop_translations_include_clear_cart_strings()
    {
        $en = include resource_path('lang/en/shop.php');
        $ar = include resource_path('lang/ar/shop.php');

        $this->assertSame('Clear Cart', $en['clear_cart']);
        $this->assertSame('تفريغ السلة', $ar['clear_cart']);
        $this->assertSame('Clear all items from your cart?', $en['clear_cart_confirm']);
        $this->assertSame('هل تريد تفريغ جميع المنتجات من السلة؟', $ar['clear_cart_confirm']);
        $this->assertSame('No / Cancel', $en['clear_cart_cancel']);
        $this->assertSame('لا / إلغاء', $ar['clear_cart_cancel']);
        $this->assertSame('Yes, Clear Cart', $en['clear_cart_yes']);
        $this->assertSame('نعم، تفريغ السلة', $ar['clear_cart_yes']);
        $this->assertArrayHasKey('cart_cleared', $en);
        $this->assertArrayHasKey('cart_cleared', $ar);
    }

    public function test_cart_page_uses_in_page_clear_modal_not_window_confirm()
    {
        $blade = file_get_contents(resource_path('views/stc_products/cart-page.blade.php'));

        $this->assertStringContainsString('id="clearCartModal"', $blade);
        $this->assertStringContainsString('data-bs-target="#clearCartModal"', $blade);
        $this->assertStringContainsString('route(\'clear_cart\')', $blade);
        $this->assertStringNotContainsString('window.confirm', $blade);
        $this->assertStringNotContainsString('onsubmit="return confirm', $blade);
    }

    public function test_guest_can_clear_cookie_cart()
    {
        $guestCart = json_encode([
            [
                'product_id' => 11,
                'price' => 40,
                'price_per_unit' => 20,
                'quantity' => 2,
            ],
            [
                'product_id' => 22,
                'price' => 15,
                'price_per_unit' => 15,
                'quantity' => 1,
            ],
        ]);

        $response = $this->withCookie('cart', $guestCart)
            ->from(route('cart-page'))
            ->post(route('clear_cart'));

        $response->assertRedirect(route('cart-page'));
        $response->assertSessionHas('success');
        $response->assertCookie('cart', json_encode([]));
    }

    public function test_logged_in_customer_can_clear_database_cart()
    {
        $customer = $this->makeCustomer();

        Cart::create([
            'user_id' => $customer->id,
            'product_id' => 101,
            'qty' => 2,
            'price' => 10,
            'total_price' => 20,
        ]);
        Cart::create([
            'user_id' => $customer->id,
            'product_id' => 202,
            'qty' => 1,
            'price' => 5,
            'total_price' => 5,
        ]);

        $this->assertSame(2, Cart::where('user_id', $customer->id)->count());

        $response = $this->actingAs($customer, 'local')
            ->from(route('cart-page'))
            ->post(route('clear_cart'));

        $response->assertRedirect(route('cart-page'));
        $response->assertSessionHas('success');
        $this->assertSame(0, Cart::where('user_id', $customer->id)->count());
        $this->assertTrue(Auth::guard('local')->check());
        $response->assertCookie('cart', json_encode([]));
    }

    public function test_clear_cart_requires_post()
    {
        $response = $this->get('/cart/clear');
        $this->assertTrue(in_array($response->status(), [405, 404], true));
    }

    protected function makeCustomer(array $overrides = []): Customer
    {
        $password = $overrides['password'] ?? 'secret12';
        unset($overrides['password']);

        return Customer::create(array_merge([
            'first_name' => 'Cart Tester',
            'email' => 'cart' . uniqid('', true) . '@example.com',
            'phone' => '0590000001',
            'password' => Hash::make($password),
            'status' => '1',
            'login_device_hash' => null,
        ], $overrides));
    }

    protected function createCustomerSchema(): void
    {
        Schema::dropIfExists('customers');

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('login_device_hash')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function createCartSchema(): void
    {
        Schema::dropIfExists('cart');

        Schema::create('cart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->integer('qty')->default(0);
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('total_price', 12, 2)->default(0);
            $table->string('session_id')->nullable();
            $table->timestamps();
        });
    }
}
