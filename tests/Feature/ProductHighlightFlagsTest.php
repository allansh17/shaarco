<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\HomeController;
use Tests\TestCase;

class ProductHighlightFlagsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        $this->seedProducts();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('products');
        Schema::dropIfExists('category_brand');
        Schema::dropIfExists('subcategory');
        Schema::dropIfExists('category');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('ads');
        Schema::dropIfExists('sliders');

        parent::tearDown();
    }

    public function test_homepage_newly_arrived_only_uses_new_products_flag()
    {
        $view = app(HomeController::class)->index();
        $products = $view->getData()['products'];

        $this->assertCount(1, $products);
        $this->assertSame('New Only', $products->first()->name);
        $this->assertNotContains('Best Only', $products->pluck('name')->all());
    }

    public function test_homepage_most_sold_prefers_best_seller()
    {
        $view = app(HomeController::class)->index();
        $most = $view->getData()['mostproducts'];

        $this->assertCount(1, $most);
        $this->assertSame('Best Only', $most->first()->name);
    }

    public function test_homepage_most_sold_falls_back_to_most_populer()
    {
        DB::table('products')->where('best_seller', 'yes')->update(['best_seller' => 'no']);

        $view = app(HomeController::class)->index();
        $most = $view->getData()['mostproducts'];

        $this->assertCount(1, $most);
        $this->assertSame('Popular Only', $most->first()->name);
    }

    public function test_products_list_filter_best_seller_is_server_side()
    {
        $request = Request::create('/product-list', 'GET', ['filter' => 'best_seller']);
        $view = app(HomeController::class)->products($request);
        $data = $view->getData();

        $this->assertSame('best_seller', $data['filter']);
        $this->assertTrue(
            $data['allProducts']->every(function ($product) {
                return $product->best_seller === 'yes';
            })
        );
        $this->assertSame(['Best Only'], $data['allProducts']->pluck('name')->all());
    }

    public function test_products_list_filter_new_products_is_server_side()
    {
        $request = Request::create('/product-list', 'GET', ['filter' => 'new_products']);
        $view = app(HomeController::class)->products($request);
        $data = $view->getData();

        $this->assertSame('new_products', $data['filter']);
        $this->assertSame(['New Only'], $data['allProducts']->pluck('name')->all());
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
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subcategory', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->unsignedInteger('category_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_brand', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('category_id');
            $table->unsignedInteger('brand_id');
            $table->timestamps();
        });

        Schema::create('sliders', function (Blueprint $table) {
            $table->increments('id');
            $table->string('customer_type')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ads', function (Blueprint $table) {
            $table->increments('id');
            $table->string('customer_type')->nullable();
            $table->integer('published_status')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('status')->default('1');
            $table->string('brands')->nullable();
            $table->string('category_id')->nullable();
            $table->string('subcategory_id')->nullable();
            $table->string('best_seller')->default('no');
            $table->string('new_products')->default('no');
            $table->string('most_populer')->default('no');
            $table->string('stock_status')->default('1');
            $table->integer('sort_order')->default(0);
            $table->decimal('normal_price', 12, 2)->nullable();
            $table->string('product_image')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function seedProducts(): void
    {
        $now = Carbon::parse('2026-12-26 12:00:00');

        DB::table('brands')->insert([
            'id' => 1,
            'name' => 'Brand',
            'status' => '2',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('category')->insert([
            'id' => 10,
            'name' => 'Category',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('products')->insert([
            [
                'id' => 1,
                'name' => 'New Only',
                'code' => 'N1',
                'status' => '1',
                'brands' => '1',
                'category_id' => '10',
                'best_seller' => 'no',
                'new_products' => 'yes',
                'most_populer' => 'no',
                'stock_status' => '1',
                'sort_order' => 1,
                'normal_price' => 10,
                'product_image' => 'a.png',
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 2,
                'name' => 'Best Only',
                'code' => 'B1',
                'status' => '1',
                'brands' => '1',
                'category_id' => '10',
                'best_seller' => 'yes',
                'new_products' => 'no',
                'most_populer' => 'no',
                'stock_status' => '1',
                'sort_order' => 2,
                'normal_price' => 20,
                'product_image' => 'b.png',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 3,
                'name' => 'Popular Only',
                'code' => 'P1',
                'status' => '1',
                'brands' => '1',
                'category_id' => '10',
                'best_seller' => 'no',
                'new_products' => 'no',
                'most_populer' => 'yes',
                'stock_status' => '1',
                'sort_order' => 3,
                'normal_price' => 30,
                'product_image' => 'c.png',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
            [
                'id' => 4,
                'name' => 'Plain Product',
                'code' => 'X1',
                'status' => '1',
                'brands' => '1',
                'category_id' => '10',
                'best_seller' => 'no',
                'new_products' => 'no',
                'most_populer' => 'no',
                'stock_status' => '1',
                'sort_order' => 4,
                'normal_price' => 40,
                'product_image' => 'd.png',
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        ]);
    }
}
