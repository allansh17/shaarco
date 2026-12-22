<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMobilePushLogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('mobile_push_logs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('body');
            $table->string('target_url', 500)->nullable();
            $table->string('image_url', 500)->nullable();
            $table->string('audience', 50)->default('all_users');
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->string('status', 30);
            $table->text('response_summary')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('mobile_push_logs');
    }
}
