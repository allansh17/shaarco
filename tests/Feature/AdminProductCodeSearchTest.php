<?php

namespace Tests\Feature;

use App\Http\Controllers\ProductController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminProductCodeSearchTest extends TestCase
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

        parent::tearDown();
    }

    public function test_admin_product_list_search_finds_product_by_exact_code()
    {
        $codes = $this->searchAdminProductsByNameFilter('HTL3150S');

        $this->assertSame(['HTL3150S'], $codes);
    }

    public function test_admin_product_list_search_finds_product_by_partial_code()
    {
        $codes = $this->searchAdminProductsByNameFilter('TR300');

        $this->assertSame(['TR30002'], $codes);
    }

    public function test_admin_product_list_search_finds_product_by_code_with_hyphen()
    {
        $codes = $this->searchAdminProductsByNameFilter('HL-22');

        $this->assertSame(['HL-22J2'], $codes);
    }

    public function test_admin_product_list_search_is_case_insensitive_for_code()
    {
        $codes = $this->searchAdminProductsByNameFilter('htl3150s');

        $this->assertSame(['HTL3150S'], $codes);
    }

    public function test_admin_product_list_search_trims_whitespace()
    {
        $codes = $this->searchAdminProductsByNameFilter('  HTL3150S  ');

        $this->assertSame(['HTL3150S'], $codes);
    }

    public function test_admin_product_list_search_still_finds_by_name()
    {
        $codes = $this->searchAdminProductsByNameFilter('Drill');

        $this->assertSame(['TR30002'], $codes);
    }

    public function test_datatables_global_search_matches_name_or_code()
    {
        $controller = $this->makeController();

        $byCode = $controller->getData('HL-22J2')->get();
        $this->assertCount(1, $byCode);
        $this->assertSame('HL-22J2', $byCode->first()->code);

        $byName = $controller->getData('Hammer')->get();
        $this->assertCount(1, $byName);
        $this->assertSame('HTL3150S', $byName->first()->code);
    }

    public function test_admin_product_list_page_placeholder_mentions_code()
    {
        $blade = file_get_contents(resource_path('views/content/product/list.blade.php'));

        $this->assertStringContainsString('placeholder="Search by name or code"', $blade);
    }

    /**
     * Mirror the Admin Product Management search box: name_s is sent as `name`.
     *
     * @return array<int, string|null>
     */
    protected function searchAdminProductsByNameFilter(string $term): array
    {
        $controller = $this->makeController();
        $results = $controller->getData(null, null, null, ['name' => $term])->get();

        return $results->pluck('code')->values()->all();
    }

    protected function makeController(): ProductController
    {
        return new ProductController(Request::create('/product/list', 'GET'));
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
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function seedProducts(): void
    {
        $now = Carbon::parse('2026-12-26 12:00:00');

        DB::table('products')->insert([
            [
                'id' => 1,
                'name' => 'Hammer Tool',
                'code' => 'HTL3150S',
                'status' => '1',
                'stock_status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'name' => 'Cordless Drill',
                'code' => 'TR30002',
                'status' => '1',
                'stock_status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 3,
                'name' => 'Jigsaw Blade',
                'code' => 'HL-22J2',
                'status' => '1',
                'stock_status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 4,
                'name' => 'Unrelated Widget',
                'code' => 'ZZ99999',
                'status' => '1',
                'stock_status' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
