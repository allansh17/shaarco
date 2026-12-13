<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSortOrderToProductsTable extends Migration
{
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('id');
            $table->index('sort_order');
        });

        // Keep today's shop order (newest first) until someone drags a product.
        $ids = DB::table('products')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->pluck('id');

        $position = 1;
        foreach ($ids as $id) {
            DB::table('products')->where('id', $id)->update(['sort_order' => $position]);
            $position++;
        }
    }

    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['sort_order']);
            $table->dropColumn('sort_order');
        });
    }
}
