<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MobilePushLog;
use App\Models\MobilePushToken;
use App\Models\Staff;
use App\Services\FirebasePushService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPushNotificationTest extends TestCase
{
    /** @var string */
    protected $serviceAccountPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->serviceAccountPath = storage_path(FirebasePushService::SERVICE_ACCOUNT_RELATIVE);
        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

        $this->createStaffSchema();
        $this->createCustomerSchema();
        $this->createPushSchemas();
    }

    protected function tearDown(): void
    {
        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

        Schema::dropIfExists('mobile_push_logs');
        Schema::dropIfExists('mobile_push_tokens');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('employee_general_info');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');

        parent::tearDown();
    }

    public function test_guest_is_redirected_from_push_notifications_page()
    {
        $response = $this->get('/admin/push-notifications');

        $response->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_can_view_push_notifications_page()
    {
        $admin = $this->makeStaff();

        // Existing admin sidebar compares $_SERVER['REQUEST_URI'] for active states.
        $_SERVER['REQUEST_URI'] = '/admin/push-notifications';

        $response = $this->actingAs($admin)->get('/admin/push-notifications');

        $response->assertOk();
        $response->assertSee('Push Notifications');
        $response->assertSee('Setup needed', false);
        $response->assertSee('Registered devices');
        $response->assertSee('Target Audience / Customer Type');
        $response->assertSee('Normal');
        $response->assertSee('Loyal');
        $response->assertSee('Wholesaler');
        $response->assertSee('Guests (not logged in)');
    }

    public function test_authenticated_admin_can_send_notification_when_firebase_is_configured()
    {
        $this->writeValidServiceAccount();
        $admin = $this->makeStaff();

        Http::fake([
            FirebasePushService::TOKEN_URL => Http::response([
                'access_token' => 'ya29.admin-test-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send' => Http::response([
                'name' => 'projects/shaarco-test/messages/99',
            ], 200),
        ]);

        $response = $this->actingAs($admin)->post('/admin/push-notifications/send', [
            'title' => 'Hello customers',
            'body' => 'New arrivals are live',
            'target_url' => 'https://shaar.ps/product/1',
            'image_url' => '',
            'audience' => 'all_users',
        ]);

        $response->assertRedirect('/admin/push-notifications');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mobile_push_logs', [
            'title' => 'Hello customers',
            'body' => 'New arrivals are live',
            'target_url' => 'https://shaar.ps/product/1',
            'audience' => 'all_users',
            'status' => 'sent',
            'sent_by' => $admin->id,
        ]);

        $this->assertSame(1, MobilePushLog::count());
    }

    public function test_admin_can_send_to_customer_type_audience()
    {
        $this->writeValidServiceAccount();
        $admin = $this->makeStaff();

        $wholesaler = Customer::create([
            'first_name' => 'Wholesale Ali',
            'phone' => '0599111001',
            'email' => 'wholesale@example.com',
            'password' => Hash::make('secret'),
            'status' => '1',
        ]);
        $wholesaler->user_type = 'wholesaler';
        $wholesaler->save();

        $retail = Customer::create([
            'first_name' => 'Retail Rana',
            'phone' => '0599111002',
            'email' => 'retail@example.com',
            'password' => Hash::make('secret'),
            'status' => '1',
        ]);
        $retail->user_type = 'normal';
        $retail->save();

        MobilePushToken::create([
            'token' => 'tok-wholesale-1',
            'user_id' => $wholesaler->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'tok-wholesale-2',
            'user_id' => $wholesaler->id,
            'platform' => 'ios',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'tok-retail-1',
            'user_id' => $retail->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'tok-guest-1',
            'user_id' => null,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);

        Http::fake([
            FirebasePushService::TOKEN_URL => Http::response([
                'access_token' => 'ya29.admin-test-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send' => Http::response([
                'name' => 'projects/shaarco-test/messages/targeted',
            ], 200),
        ]);

        $response = $this->actingAs($admin)->post('/admin/push-notifications/send', [
            'title' => 'Wholesale only',
            'body' => 'Dealer pricing update',
            'audience' => 'wholesaler',
        ]);

        $response->assertRedirect('/admin/push-notifications');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mobile_push_logs', [
            'title' => 'Wholesale only',
            'audience' => 'wholesaler',
            'status' => 'sent',
        ]);

        $log = MobilePushLog::first();
        $this->assertStringContainsString('Sent to 2 of 2 devices', $log->response_summary);

        Http::assertSentCount(3); // 1 OAuth + 2 device sends

        $deviceTokensSent = [];
        Http::assertSent(function ($request) use (&$deviceTokensSent) {
            if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send') {
                return true;
            }

            $token = $request->data()['message']['token'] ?? null;
            if ($token !== null) {
                $deviceTokensSent[] = $token;
            }

            return isset($request->data()['message']['token'])
                && !isset($request->data()['message']['topic']);
        });

        sort($deviceTokensSent);
        $this->assertSame(['tok-wholesale-1', 'tok-wholesale-2'], $deviceTokensSent);
    }

    public function test_admin_validation_rejects_invalid_audience()
    {
        $this->writeValidServiceAccount();
        $admin = $this->makeStaff();

        $response = $this->actingAs($admin)->from('/admin/push-notifications')->post('/admin/push-notifications/send', [
            'title' => 'Nope',
            'body' => 'Bad audience',
            'audience' => 'vip_invented',
        ]);

        $response->assertRedirect('/admin/push-notifications');
        $response->assertSessionHasErrors('audience');
        $this->assertSame(0, MobilePushLog::count());
    }

    protected function makeStaff(): Staff
    {
        return Staff::create([
            'first_name' => 'Allan',
            'last_name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
        ]);
    }

    protected function createStaffSchema(): void
    {
        // Minimal staff table used by the web guard (App\Models\Staff).
        Schema::create('employee_general_info', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Spatie permission stubs so HasRoles does not explode in tests.
        Schema::create('permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
        });

        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
        });

        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id'], 'role_has_permissions_permission_id_role_id_primary');
        });
    }

    protected function createCustomerSchema(): void
    {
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
    }

    protected function createPushSchemas(): void
    {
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

    protected function writeValidServiceAccount(): void
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        $this->assertNotFalse($key);

        $exported = '';
        openssl_pkey_export($key, $exported);

        file_put_contents($this->serviceAccountPath, json_encode([
            'type' => 'service_account',
            'project_id' => 'shaarco-test',
            'private_key' => $exported,
            'client_email' => 'firebase-adminsdk@shaarco-test.iam.gserviceaccount.com',
        ]));
    }
}
