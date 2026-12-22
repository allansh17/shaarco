<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MobilePushToken;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobilePushApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mobile_push_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token', 255)->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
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
        Schema::dropIfExists('customers');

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
            'user_id' => null,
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
            'user_id' => 42,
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
        // Guest/API refresh must not wipe an existing linked customer.
        $this->assertSame(42, (int) $row->user_id);
        $this->assertTrue($row->last_seen_at->eq(Carbon::parse('2026-12-22 12:00:00')));
    }

    public function test_web_register_links_guest_token_when_customer_logs_in()
    {
        MobilePushToken::create([
            'token' => 'webview-token',
            'platform' => 'android',
            'user_id' => null,
            'last_seen_at' => Carbon::parse('2026-12-22 09:00:00'),
        ]);

        $customer = Customer::create([
            'first_name' => 'Sara',
            'phone' => '0599000001',
            'email' => 'sara@example.com',
            'password' => Hash::make('secret'),
            'status' => '1',
        ]);
        // user_type is not mass-assignable on Customer in this codebase.
        $customer->user_type = 'loyal';
        $customer->save();

        Carbon::setTestNow(Carbon::parse('2026-12-22 11:00:00'));

        $response = $this->actingAs($customer, 'local')->postJson('/mobile/push/register', [
            'token' => 'webview-token',
            'platform' => 'android',
            'lang' => 'ar',
            'app_version' => '1.0.13',
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);

        $row = MobilePushToken::where('token', 'webview-token')->first();
        $this->assertSame((int) $customer->id, (int) $row->user_id);
        $this->assertSame('ar', $row->lang);
        $this->assertSame('1.0.13', $row->app_version);
    }

    public function test_register_clear_user_unlinks_existing_customer()
    {
        MobilePushToken::create([
            'token' => 'logout-token',
            'platform' => 'android',
            'user_id' => 7,
            'last_seen_at' => Carbon::now(),
        ]);

        $response = $this->postJson('/api/mobile/push/register', [
            'token' => 'logout-token',
            'platform' => 'android',
            'clear_user' => true,
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);
        $this->assertNull(MobilePushToken::where('token', 'logout-token')->value('user_id'));
    }

    public function test_unlink_endpoint_clears_user_id_for_token()
    {
        MobilePushToken::create([
            'token' => 'to-unlink',
            'platform' => 'android',
            'user_id' => 9,
            'last_seen_at' => Carbon::now(),
        ]);

        $response = $this->postJson('/mobile/push/unlink', [
            'token' => 'to-unlink',
        ]);

        $response->assertOk()->assertExactJson(['ok' => true]);
        $this->assertNull(MobilePushToken::where('token', 'to-unlink')->value('user_id'));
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
