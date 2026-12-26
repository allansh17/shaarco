<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CartQuantityUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('cart');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
        parent::tearDown();
    }

    public function test_logged_in_customer_can_increase_quantity_via_json()
    {
        $customer = $this->makeCustomer();
        $product = $this->makeProduct(['normal_price' => 25.00]);

        Cart::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'qty' => 2,
            'price' => 25.00,
            'total_price' => 50.00,
        ]);

        Auth::guard('local')->login($customer);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post('/update-quantity', [
            'product_id' => $product->id,
            'quantity' => 4,
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'qty' => 4,
                'removed' => false,
                'line_total' => 100,
                'line_total_formatted' => '100.00',
                'grand_total' => 100,
                'grand_total_formatted' => '100.00',
                'total_items' => 4,
                'cart_count' => 4,
            ]);

        $this->assertDatabaseHas('cart', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'qty' => 4,
            'total_price' => 100,
        ]);
    }

    public function test_logged_in_customer_can_remove_item_when_qty_hits_zero_via_json()
    {
        $customer = $this->makeCustomer();
        $keep = $this->makeProduct(['name' => 'Keep', 'normal_price' => 10.00]);
        $remove = $this->makeProduct(['name' => 'Remove', 'normal_price' => 15.00]);

        Cart::create([
            'user_id' => $customer->id,
            'product_id' => $keep->id,
            'qty' => 1,
            'price' => 10.00,
            'total_price' => 10.00,
        ]);
        Cart::create([
            'user_id' => $customer->id,
            'product_id' => $remove->id,
            'qty' => 1,
            'price' => 15.00,
            'total_price' => 15.00,
        ]);

        Auth::guard('local')->login($customer);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post('/update-quantity', [
            'product_id' => $remove->id,
            'quantity' => 0,
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'qty' => 0,
                'removed' => true,
                'line_total' => 0,
                'grand_total' => 10,
                'grand_total_formatted' => '10.00',
                'total_items' => 1,
                'cart_count' => 1,
            ]);

        $this->assertDatabaseMissing('cart', [
            'user_id' => $customer->id,
            'product_id' => $remove->id,
        ]);
        $this->assertDatabaseHas('cart', [
            'user_id' => $customer->id,
            'product_id' => $keep->id,
            'qty' => 1,
        ]);
    }

    public function test_guest_can_update_cookie_cart_quantity_via_json()
    {
        $product = $this->makeProduct(['normal_price' => 12.50]);

        $cookieCart = [[
            'product_id' => $product->id,
            'quantity' => 1,
            'price_per_unit' => 12.50,
            'price' => 12.50,
        ]];

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->withCookie('cart', json_encode($cookieCart))
            ->post('/update-quantity', [
                'product_id' => $product->id,
                'quantity' => 3,
            ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'qty' => 3,
                'removed' => false,
                'line_total' => 37.5,
                'line_total_formatted' => '37.50',
                'grand_total' => 37.5,
                'grand_total_formatted' => '37.50',
                'total_items' => 3,
                'cart_count' => 3,
            ]);

        $queued = Cookie::getQueuedCookies();
        $cartCookie = collect($queued)->first(function ($cookie) {
            return $cookie->getName() === 'cart';
        });

        $this->assertNotNull($cartCookie);
        $decoded = json_decode($cartCookie->getValue(), true);
        $this->assertIsArray($decoded);
        $this->assertCount(1, $decoded);
        $this->assertSame($product->id, (int) $decoded[0]['product_id']);
        $this->assertSame(3, (int) $decoded[0]['quantity']);
        $this->assertEquals(37.5, (float) $decoded[0]['price']);
    }

    public function test_guest_can_remove_cookie_cart_item_when_qty_hits_zero_via_json()
    {
        $keep = $this->makeProduct(['name' => 'Guest Keep', 'normal_price' => 8.00]);
        $remove = $this->makeProduct(['name' => 'Guest Remove', 'normal_price' => 9.00]);

        $cookieCart = [
            [
                'product_id' => $keep->id,
                'quantity' => 2,
                'price_per_unit' => 8.00,
                'price' => 16.00,
            ],
            [
                'product_id' => $remove->id,
                'quantity' => 1,
                'price_per_unit' => 9.00,
                'price' => 9.00,
            ],
        ];

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->withCookie('cart', json_encode($cookieCart))
            ->post('/update-quantity', [
                'product_id' => $remove->id,
                'quantity' => 0,
            ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'removed' => true,
                'qty' => 0,
                'grand_total' => 16,
                'total_items' => 2,
                'cart_count' => 2,
            ]);

        $queued = Cookie::getQueuedCookies();
        $cartCookie = collect($queued)->first(function ($cookie) {
            return $cookie->getName() === 'cart';
        });

        $this->assertNotNull($cartCookie);
        $decoded = json_decode($cartCookie->getValue(), true);
        $this->assertCount(1, $decoded);
        $this->assertSame($keep->id, (int) $decoded[0]['product_id']);
    }

    public function test_non_ajax_quantity_update_redirects_to_cart_page()
    {
        $customer = $this->makeCustomer();
        $product = $this->makeProduct(['normal_price' => 20.00]);

        Cart::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'qty' => 1,
            'price' => 20.00,
            'total_price' => 20.00,
        ]);

        Auth::guard('local')->login($customer);

        $response = $this->post('/update-quantity', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart-page'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('cart', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'qty' => 2,
            'total_price' => 40,
        ]);
    }

    protected function makeCustomer(array $overrides = []): Customer
    {
        $password = $overrides['password'] ?? 'secret12';
        unset($overrides['password']);

        $customer = Customer::create(array_merge([
            'first_name' => 'Cart Tester',
            'email' => 'cart' . uniqid('', true) . '@example.com',
            'phone' => '059' . substr(uniqid(), -7),
            'password' => Hash::make($password),
            'status' => '1',
            'login_device_hash' => null,
        ], $overrides));

        DB::table('customers')->where('id', $customer->id)->update([
            'user_type' => 'normal',
        ]);

        return $customer->fresh();
    }

    protected function makeProduct(array $overrides = []): Product
    {
        $id = DB::table('products')->insertGetId(array_merge([
            'name' => 'Test Product',
            'code' => 'T' . uniqid(),
            'status' => '1',
            'stock_status' => '1',
            'normal_price' => 10.00,
            'loyal_price' => 9.00,
            'wholesaler_price' => 8.00,
            'product_image' => null,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ], $overrides));

        return Product::findOrFail($id);
    }

    protected function createSchema(): void
    {
        Schema::dropIfExists('cart');
        Schema::dropIfExists('products');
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

        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('status')->default('1');
            $table->string('stock_status')->default('1');
            $table->decimal('normal_price', 12, 2)->nullable();
            $table->decimal('loyal_price', 12, 2)->nullable();
            $table->decimal('wholesaler_price', 12, 2)->nullable();
            $table->string('product_image')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cart', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('product_id')->nullable();
            $table->integer('qty')->default(1);
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('total_price', 12, 2)->nullable();
            $table->string('session_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
