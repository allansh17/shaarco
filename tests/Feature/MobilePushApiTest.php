<?php

namespace Tests\Feature;

use App\Models\MobilePushToken;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobilePushApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mobile_push_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('lang', 10)->nullable();
            $table->string('app_version', 32)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('mobile_push_tokens');

        parent::tearDown();
    }

    public function test_register_endpoint_creates_token_and_returns_ok()
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));

        $response = $this->postJson('/api/mobile/push/register', [
            'token' => 'device-token-abc',
            'platform' => 'android',
            'lang' => 'ar',
            'app_version' => '1.0.11',
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);

        $this->assertDatabaseHas('mobile_push_tokens', [
            'token' => 'device-token-abc',
            'platform' => 'android',
            'lang' => 'ar',
            'app_version' => '1.0.11',
        ]);

        $row = MobilePushToken::where('token', 'device-token-abc')->first();
        $this->assertNotNull($row);
        $this->assertTrue($row->last_seen_at->eq(Carbon::parse('2026-12-22 10:00:00')));
    }

    public function test_register_endpoint_upserts_existing_token()
    {
        MobilePushToken::create([
            'token' => 'same-token',
            'platform' => 'android',
            'lang' => 'en',
            'app_version' => '1.0.10',
            'last_seen_at' => Carbon::parse('2026-01-01 00:00:00'),
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-22 12:00:00'));

        $response = $this->postJson('/api/mobile/push/register', [
            'token' => 'same-token',
            'platform' => 'ios',
            'lang' => 'ar',
            'app_version' => '1.0.12',
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);

        $this->assertSame(1, MobilePushToken::count());

        $row = MobilePushToken::where('token', 'same-token')->first();
        $this->assertSame('ios', $row->platform);
        $this->assertSame('ar', $row->lang);
        $this->assertSame('1.0.12', $row->app_version);
        $this->assertTrue($row->last_seen_at->eq(Carbon::parse('2026-12-22 12:00:00')));
    }

    public function test_register_endpoint_rejects_missing_token()
    {
        $response = $this->postJson('/api/mobile/push/register', [
            'platform' => 'android',
        ]);

        $response->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertSame(0, MobilePushToken::count());
    }

    public function test_register_endpoint_rejects_invalid_platform()
    {
        $response = $this->postJson('/api/mobile/push/register', [
            'token' => 'tok',
            'platform' => 'windows',
        ]);

        $response->assertStatus(422)->assertJsonPath('ok', false);
    }
}
