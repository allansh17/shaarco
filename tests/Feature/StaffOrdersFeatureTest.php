<?php

namespace Tests\Feature;

use App\Models\Checkout;
use App\Models\Customer;
use App\Models\MobilePushToken;
use App\Models\Staff;
use App\Models\StaffOrderAccess;
use App\Models\StaffOrderStatus;
use App\Services\FirebasePushService;
use App\Services\StaffOrderPushNotifier;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StaffOrdersFeatureTest extends TestCase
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

        $this->createCoreSchemas();
    }

    protected function tearDown(): void
    {
        if (is_file($this->serviceAccountPath)) {
            @unlink($this->serviceAccountPath);
        }

        Schema::dropIfExists('staff_order_statuses');
        Schema::dropIfExists('staff_order_access');
        Schema::dropIfExists('product_orders');
        Schema::dropIfExists('products');
        Schema::dropIfExists('checkouts');
        Schema::dropIfExists('mobile_push_tokens');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');
        Schema::dropIfExists('cart');
        Schema::dropIfExists('employee_general_info');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('existing_orders_sentinel');

        parent::tearDown();
    }

    public function test_migrations_up_and_down_are_standalone_and_reversible()
    {
        // Sentinel "existing" tables — must survive staff migrations untouched.
        Schema::create('existing_orders_sentinel', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('keep-me');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('label')->default('untouched');
            $table->timestamps();
        });

        // Drop staff tables from setUp, then re-run the real migration classes.
        Schema::dropIfExists('staff_order_statuses');
        Schema::dropIfExists('staff_order_access');

        require_once database_path('migrations/2026_12_26_100001_create_staff_order_access_table.php');
        require_once database_path('migrations/2026_12_26_100002_create_staff_order_statuses_table.php');

        $accessMigration = new \CreateStaffOrderAccessTable();
        $statusMigration = new \CreateStaffOrderStatusesTable();

        $accessMigration->up();
        $statusMigration->up();

        $this->assertTrue(Schema::hasTable('staff_order_access'));
        $this->assertTrue(Schema::hasTable('staff_order_statuses'));
        $this->assertTrue(Schema::hasColumns('staff_order_access', ['id', 'customer_id', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('staff_order_statuses', [
            'id', 'order_id', 'status', 'updated_by_customer_id', 'created_at', 'updated_at',
        ]));

        // Existing tables still present with original columns (never altered).
        $this->assertTrue(Schema::hasTable('existing_orders_sentinel'));
        $this->assertTrue(Schema::hasTable('checkouts'));
        $this->assertTrue(Schema::hasTable('customers'));
        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasTable('product_orders'));
        $this->assertTrue(Schema::hasColumn('orders', 'label'));
        $this->assertFalse(Schema::hasColumn('checkouts', 'staff_status'));
        $this->assertFalse(Schema::hasColumn('orders', 'fulfillment_status'));
        $this->assertFalse(Schema::hasColumn('customers', 'staff_order_access'));

        $statusMigration->down();
        $accessMigration->down();

        $this->assertFalse(Schema::hasTable('staff_order_access'));
        $this->assertFalse(Schema::hasTable('staff_order_statuses'));
        $this->assertTrue(Schema::hasTable('existing_orders_sentinel'));
        $this->assertTrue(Schema::hasTable('checkouts'));
        $this->assertTrue(Schema::hasTable('customers'));
        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasTable('product_orders'));

        Schema::dropIfExists('orders');
    }

    public function test_guest_is_redirected_to_customer_login_with_intended_url()
    {
        $response = $this->get('/staff/orders/42');

        $response->assertRedirect(route('sign_in'));
        $this->assertSame(url('/staff/orders/42'), session('url.intended'));
    }

    public function test_non_staff_customer_gets_403()
    {
        $customer = $this->makeCustomer('regular@example.com');

        $response = $this->actingAs($customer, 'local')->get('/staff/orders');

        $response->assertForbidden();
    }

    public function test_authorized_staff_customer_gets_200()
    {
        $customer = $this->makeCustomer('staff@example.com');
        StaffOrderAccess::create(['customer_id' => $customer->id]);

        $response = $this->actingAs($customer, 'local')->get('/staff/orders');

        $response->assertOk();
        $response->assertSee(__('shop.staff_orders_title'), false);
    }

    public function test_revoked_staff_customer_gets_403()
    {
        $customer = $this->makeCustomer('revoked@example.com');
        $row = StaffOrderAccess::create(['customer_id' => $customer->id]);
        $row->delete();

        $response = $this->actingAs($customer, 'local')->get('/staff/orders');

        $response->assertForbidden();
    }

    public function test_admin_can_grant_and_revoke_staff_order_access()
    {
        $admin = $this->makeStaff();
        $customer = $this->makeCustomer('toggle@example.com');

        $grant = $this->actingAs($admin)->postJson('/admin/staff-order-access/toggle', [
            'customer_id' => $customer->id,
            'enabled' => 1,
        ]);

        $grant->assertOk();
        $grant->assertJson(['code' => 200, 'enabled' => true]);
        $this->assertTrue(StaffOrderAccess::grantsAccessTo((int) $customer->id));

        $revoke = $this->actingAs($admin)->postJson('/admin/staff-order-access/toggle', [
            'customer_id' => $customer->id,
            'enabled' => 0,
        ]);

        $revoke->assertOk();
        $revoke->assertJson(['code' => 200, 'enabled' => false]);
        $this->assertFalse(StaffOrderAccess::grantsAccessTo((int) $customer->id));
    }

    public function test_new_order_fcm_targets_only_staff_access_tokens_with_url_and_link()
    {
        $this->writeValidServiceAccount();

        $staff = $this->makeCustomer('push-staff@example.com', 'Staff Sara');
        $other = $this->makeCustomer('push-other@example.com', 'Other Omar');
        StaffOrderAccess::create(['customer_id' => $staff->id]);

        MobilePushToken::create([
            'token' => 'tok-staff-device',
            'user_id' => $staff->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'tok-other-device',
            'user_id' => $other->id,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);
        MobilePushToken::create([
            'token' => 'tok-guest-device',
            'user_id' => null,
            'platform' => 'android',
            'last_seen_at' => Carbon::now(),
        ]);

        $checkout = Checkout::create([
            'user_id' => null,
            'guest_first_name' => 'Guest',
            'guest_last_name' => 'Buyer',
            'guest_phone' => '0599123456',
            'message' => 'Please call',
            'product_id' => '1',
            'qty' => '2',
        ]);

        // Minimal product_orders row so item count is non-zero when summarize runs.
        \DB::table('product_orders')->insert([
            'product_id' => 1,
            'checkout_id' => $checkout->id,
            'qty' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Http::fake([
            FirebasePushService::TOKEN_URL => Http::response([
                'access_token' => 'ya29.staff-test-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send' => Http::response([
                'name' => 'projects/shaarco-test/messages/staff-1',
            ], 200),
        ]);

        $result = app(StaffOrderPushNotifier::class)->notifyNewOrder($checkout, null);

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['sent']);

        $expectedUrl = 'https://shaar.ps/staff/orders/' . $checkout->id;
        $tokensSent = [];

        Http::assertSent(function ($request) use (&$tokensSent, $expectedUrl) {
            if ($request->url() === FirebasePushService::TOKEN_URL) {
                return true;
            }

            if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/shaarco-test/messages:send') {
                return false;
            }

            $message = $request->data()['message'] ?? [];
            $tokensSent[] = $message['token'] ?? null;

            return ($message['token'] ?? null) === 'tok-staff-device'
                && ($message['data']['url'] ?? null) === $expectedUrl
                && ($message['data']['link'] ?? null) === $expectedUrl
                && isset($message['notification']['title'])
                && isset($message['notification']['body']);
        });

        $this->assertSame(['tok-staff-device'], array_values(array_filter($tokensSent)));
    }

    public function test_staff_can_update_fulfillment_status()
    {
        $customer = $this->makeCustomer('status@example.com');
        StaffOrderAccess::create(['customer_id' => $customer->id]);

        $checkout = Checkout::create([
            'guest_first_name' => 'Ahmad',
            'guest_last_name' => 'Ali',
            'guest_phone' => '0569123456',
            'product_id' => '1',
            'qty' => '1',
        ]);

        $response = $this->actingAs($customer, 'local')->post(
            '/staff/orders/' . $checkout->id . '/status',
            ['status' => StaffOrderStatus::STATUS_PREPARING]
        );

        $response->assertRedirect(route('staff.orders.show', ['id' => $checkout->id]));

        $row = StaffOrderStatus::query()->where('order_id', $checkout->id)->first();
        $this->assertNotNull($row);
        $this->assertSame(StaffOrderStatus::STATUS_PREPARING, $row->status);
        $this->assertSame((int) $customer->id, (int) $row->updated_by_customer_id);
    }

    public function test_whatsapp_link_normalizes_palestinian_mobile()
    {
        $this->assertSame(
            'https://wa.me/970599123456',
            \App\Support\StaffPhoneLinks::whatsappHref('0599123456')
        );
        $this->assertSame(
            'https://wa.me/970569123456',
            \App\Support\StaffPhoneLinks::whatsappHref('0569123456')
        );
        $this->assertSame('tel:0599123456', \App\Support\StaffPhoneLinks::telHref('059-912-3456'));
    }

    protected function makeCustomer(string $email, string $firstName = 'Test'): Customer
    {
        return Customer::create([
            'first_name' => $firstName,
            'phone' => '0599' . substr(md5($email), 0, 6),
            'email' => $email,
            'password' => Hash::make('secret123'),
            'status' => '1',
        ]);
    }

    protected function makeStaff(): Staff
    {
        return Staff::create([
            'first_name' => 'Allan',
            'last_name' => 'Admin',
            'email' => 'admin-staff-orders@example.com',
            'password' => Hash::make('secret'),
        ]);
    }

    protected function createCoreSchemas(): void
    {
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
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });
        Schema::create('role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('staff_order_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->unique();
            $table->timestamps();
        });

        Schema::create('staff_order_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique();
            $table->string('status', 32)->default('new');
            $table->unsignedBigInteger('updated_by_customer_id')->nullable();
            $table->timestamps();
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

        Schema::create('checkouts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('guest_first_name')->nullable();
            $table->string('guest_last_name')->nullable();
            $table->string('guest_phone')->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_location')->nullable();
            $table->text('product_id')->nullable();
            $table->text('qty')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->string('product_image')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->decimal('loyal_price', 10, 2)->nullable();
            $table->decimal('wholesaler_price', 10, 2)->nullable();
            $table->decimal('mrp', 10, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('checkout_id')->nullable();
            $table->integer('qty')->nullable();
            $table->timestamps();
        });

        // Storefront chrome used by staff order views.
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('category', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('setting_company', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('company_logo')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        \DB::table('setting_company')->insert([
            'id' => 1,
            'company_name' => 'ShaarCo Test',
            'company_logo' => null,
            'phone' => null,
            'email' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('cart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->integer('qty')->nullable();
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
