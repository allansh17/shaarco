<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUserIdToMobilePushTokensTable extends Migration
{
    /**
     * Run the migrations.
     *
     * Links FCM tokens to logged-in storefront customers (`customers.id`).
     * Column is named user_id to match the request contract; values are customer IDs
     * from the `local` auth guard (not staff / web guard).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('mobile_push_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->index()->after('token');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('mobile_push_tokens', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
}
