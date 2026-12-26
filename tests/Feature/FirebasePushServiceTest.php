<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MobilePushToken;
use App\Services\FirebasePushService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FirebasePushServiceTest extends TestCase
{
    /** @var string */
    protected $serviceAccountPath;

    /** @var resource|null */
    protected $rsaKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serviceAccountPath = storage_path(FirebasePushService::SERVICE_ACCOUNT_RELATIVE);

        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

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
        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

        Schema::dropIfExists('mobile_push_tokens');
        Schema::dropIfExists('customers');

        if (is_resource($this->rsaKey) || (PHP_VERSION_ID >= 80000 && $this->rsaKey instanceof \OpenSSLAsymmetricKey)) {
            // no-op free on PHP 8+; keep tearDown tidy
        }

        parent::tearDown();
    }

    public function test_is_configured_false_when_service_account_missing()
    {
        $service = new FirebasePushService();

        $this->assertFalse($service->isConfigured());

        $status = $service->connectionStatus();
        $this->assertFalse($status['connected']);
        $this->assertStringContainsString('Setup needed', $status['label']);
    }

    public function test_is_configured_false_when_json_invalid()
    {
        file_put_contents($this->serviceAccountPath, '{not-json');

        $service = new FirebasePushService();

        $this->assertFalse($service->isConfigured());
        $this->assertStringContainsString('Setup needed', $service->connectionStatus()['label']);
    }

    public function test_is_configured_true_with_valid_service_account()
    {
        $this->writeValidServiceAccount();

        $service = new FirebasePushService();

        $this->assertTrue($service->isConfigured());

        $status = $service->connectionStatus();
        $this->assertTrue($status['connected']);
        $this->assertSame('Firebase Connected', $status['label']);
        $this->assertStringContainsString('shaarco-test', $status['detail']);
    }

    public function test_send_to_topic_fails_clearly_when_credentials_missing()
    {
        $service = new FirebasePushService();

        $result = $service->sendToTopic([
            'title' => 'Hello',
            'body' => 'World',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertSame('failed', $result['status']);
        $this->assertStringContainsString('firebase-service-account.json', $result['summary']);
    }

    public function test_send_to_topic_posts_expected_fcm_payload()
    {
        $this->writeValidServiceAccount();

        Http::fake([
            FirebasePushService::TOKEN_URL => Http::response([
                'access_token' => 'ya29.test-access-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send' => Http::response([
                'name' => 'projects/shaarco-test/messages/0:123',
            ], 200),
        ]);

        $service = new FirebasePushService();

        $result = $service->sendToTopic([
            'title' => 'Weekend sale',
            'body' => 'Up to 20% off',
            'target_url' => 'https://shaar.ps/product/demo',
            'image_url' => 'https://shaar.ps/uploads/demo.jpg',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('sent', $result['status']);
        $this->assertStringContainsString('all_users', $result['summary']);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send') {
                return false;
            }

            $payload = $request->data();
            $message = $payload['message'] ?? [];

            return ($message['topic'] ?? null) === 'all_users'
                && ($message['notification']['title'] ?? null) === 'Weekend sale'
                && ($message['notification']['body'] ?? null) === 'Up to 20% off'
                && ($message['notification']['image'] ?? null) === 'https://shaar.ps/uploads/demo.jpg'
                && ($message['data']['url'] ?? null) === 'https://shaar.ps/product/demo'
                && ($message['data']['link'] ?? null) === 'https://shaar.ps/product/demo'
                && ($message['android']['notification']['channel_id'] ?? null) === 'shaarco_general'
                && $request->hasHeader('Authorization', 'Bearer ya29.test-access-token');
        });
    }

    public function test_tokens_for_audience_filters_by_customer_type_and_guests()
    {
        $loyal = Customer::create([
            'first_name' => 'Loyal Lina',
            'phone' => '0599222001',
            'email' => 'loyal@example.com',
            'password' => Hash::make('secret'),
            'status' => '1',
        ]);
        $loyal->user_type = 'loyal';
        $loyal->save();

        $normal = Customer::create([
            'first_name' => 'Normal Nour',
            'phone' => '0599222002',
            'email' => 'normal@example.com',
            'password' => Hash::make('secret'),
            'status' => '1',
        ]);
        $normal->user_type = 'normal';
        $normal->save();

        MobilePushToken::create([
            'token' => 'loyal-a',
            'user_id' => $loyal->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'normal-a',
            'user_id' => $normal->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'guest-a',
            'user_id' => null,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);

        $service = new FirebasePushService();

        $loyalTokens = $service->tokensForAudience('loyal')->pluck('token')->all();
        $guestTokens = $service->tokensForAudience('guests')->pluck('token')->all();

        $this->assertSame(['loyal-a'], $loyalTokens);
        $this->assertSame(['guest-a'], $guestTokens);
    }

    public function test_send_to_tokens_prunes_unregistered_and_reuses_oauth_token()
    {
        $this->writeValidServiceAccount();

        MobilePushToken::create([
            'token' => 'good-token',
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'dead-token',
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);

        $oauthCalls = 0;

        Http::fake(function ($request) use (&$oauthCalls) {
            if ($request->url() === FirebasePushService::TOKEN_URL) {
                $oauthCalls++;

                return Http::response([
                    'access_token' => 'ya29.batch-token',
                    'expires_in' => 3600,
                ], 200);
            }

            $token = $request->data()['message']['token'] ?? null;
            if ($token === 'dead-token') {
                return Http::response([
                    'error' => [
                        'code' => 404,
                        'message' => 'Requested entity was not found.',
                        'status' => 'NOT_FOUND',
                        'details' => [
                            ['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED'],
                        ],
                    ],
                ], 404);
            }

            return Http::response([
                'name' => 'projects/shaarco-test/messages/ok',
            ], 200);
        });

        $service = new FirebasePushService();
        $result = $service->sendToTokens(
            MobilePushToken::orderBy('id')->get(),
            [
                'title' => 'Batch',
                'body' => 'Hello devices',
            ]
        );

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['sent']);
        $this->assertSame(1, $result['failed']);
        $this->assertSame(1, $result['pruned']);
        $this->assertSame('Sent to 1 of 2 devices (1 expired token removed).', $result['summary']);
        $this->assertSame(1, $oauthCalls, 'OAuth token should be minted once and reused for the batch');
        $this->assertDatabaseMissing('mobile_push_tokens', ['token' => 'dead-token']);
        $this->assertDatabaseHas('mobile_push_tokens', ['token' => 'good-token']);
    }

    protected function writeValidServiceAccount(): void
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        $this->assertNotFalse($key, 'Failed to generate RSA key for test.');

        $exported = '';
        openssl_pkey_export($key, $exported);
        $this->rsaKey = $key;

        $json = json_encode([
            'type' => 'service_account',
            'project_id' => 'shaarco-test',
            'private_key_id' => 'test-key-id',
            'private_key' => $exported,
            'client_email' => 'firebase-adminsdk@shaarco-test.iam.gserviceaccount.com',
            'client_id' => '1234567890',
            'auth_uri' => 'https://accounts.google.com/o/oauth2/auth',
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        file_put_contents($this->serviceAccountPath, $json);
    }
}
