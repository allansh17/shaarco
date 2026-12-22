<?php

namespace Tests\Feature;

use App\Services\FirebasePushService;
use Illuminate\Support\Facades\Http;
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
    }

    protected function tearDown(): void
    {
        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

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
                && ($message['android']['notification']['channel_id'] ?? null) === 'shaarco_general'
                && $request->hasHeader('Authorization', 'Bearer ya29.test-access-token');
        });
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
