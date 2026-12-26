<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerEmailOrPhoneLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createCustomerSchema();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('customers');
        parent::tearDown();
    }

    public function test_customer_can_login_with_email()
    {
        $this->makeCustomer([
            'email' => 'rana@example.com',
            'phone' => '0591234567',
        ]);

        $response = $this->from('/login')->post('/log_inData', [
            'email' => 'rana@example.com',
            'password' => 'secret12',
        ]);

        $response->assertRedirect(route('index'));
        $this->assertTrue(Auth::guard('local')->check());
        $this->assertSame('rana@example.com', Auth::guard('local')->user()->email);
    }

    /**
     * @dataProvider phoneLoginProvider
     */
    public function test_customer_can_login_with_phone_variants(string $loginPhone)
    {
        $this->makeCustomer([
            'email' => 'ali@example.com',
            'phone' => '0591234567',
        ]);

        Auth::guard('local')->logout();

        $response = $this->from('/login')->post('/log_inData', [
            'email' => $loginPhone,
            'password' => 'secret12',
        ]);

        $response->assertRedirect(route('index'));
        $this->assertTrue(Auth::guard('local')->check());
        $this->assertSame('0591234567', Auth::guard('local')->user()->phone);
    }

    public function phoneLoginProvider(): array
    {
        return [
            'local' => ['0591234567'],
            'plus_970' => ['+970591234567'],
            'plus_972' => ['+972591234567'],
            '970_no_plus' => ['970591234567'],
            '972_no_plus' => ['972591234567'],
            'spaced' => ['059 123 4567'],
            'dashed' => ['059-123-4567'],
            'national_9' => ['591234567'],
        ];
    }

    public function test_customer_can_login_when_stored_phone_has_spaces_or_dashes()
    {
        $this->makeCustomer([
            'email' => 'spaced@example.com',
            'phone' => '059-123 4567',
        ]);

        $response = $this->from('/login')->post('/log_inData', [
            'email' => '+970591234567',
            'password' => 'secret12',
        ]);

        $response->assertRedirect(route('index'));
        $this->assertTrue(Auth::guard('local')->check());
    }

    public function test_wrong_phone_password_returns_generic_invalid_credentials()
    {
        $this->makeCustomer([
            'email' => 'ali@example.com',
            'phone' => '0591234567',
        ]);

        $response = $this->from('/login')->post('/log_inData', [
            'email' => '0591234567',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('failed');
        $this->assertFalse(Auth::guard('local')->check());
    }

    public function test_unknown_phone_returns_generic_invalid_credentials_without_leaking()
    {
        $response = $this->from('/login')->post('/log_inData', [
            'email' => '0599999999',
            'password' => 'secret12',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('failed');
        $failed = session('failed');
        $this->assertIsString($failed);
        $this->assertStringNotContainsStringIgnoringCase('not registered', $failed);
        $this->assertStringNotContainsString('غير مسجّل', $failed);
        $this->assertFalse(Auth::guard('local')->check());
    }

    public function test_duplicate_phone_logs_in_only_the_password_match()
    {
        $this->makeCustomer([
            'email' => 'one@example.com',
            'phone' => '0591111111',
            'password' => 'alpha-pass',
        ]);
        $winner = $this->makeCustomer([
            'email' => 'two@example.com',
            'phone' => '059-111-1111',
            'password' => 'beta-pass',
        ]);

        $response = $this->from('/login')->post('/log_inData', [
            'email' => '+972591111111',
            'password' => 'beta-pass',
        ]);

        $response->assertRedirect(route('index'));
        $this->assertTrue(Auth::guard('local')->check());
        $this->assertSame($winner->id, Auth::guard('local')->id());
    }

    protected function makeCustomer(array $overrides = []): Customer
    {
        $password = $overrides['password'] ?? 'secret12';
        unset($overrides['password']);

        return Customer::create(array_merge([
            'first_name' => 'Test User',
            'email' => 'user' . uniqid('', true) . '@example.com',
            'phone' => '0590000000',
            'password' => Hash::make($password),
            'status' => '1',
            'login_device_hash' => null,
        ], $overrides));
    }

    protected function createCustomerSchema(): void
    {
        Schema::dropIfExists('customers');

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('login_device_hash')->nullable();
            $table->string('user_type')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
}
