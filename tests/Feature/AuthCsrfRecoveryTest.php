<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthCsrfRecoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createAuthPageSchemas();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('brands');
        Schema::dropIfExists('category');
        Schema::dropIfExists('setting_company');
        parent::tearDown();
    }

    public function test_login_page_sends_no_cache_headers()
    {
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    public function test_register_page_sends_no_cache_headers()
    {
        $response = $this->get('/signup');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    public function test_forgot_password_page_sends_no_cache_headers()
    {
        $response = $this->get('/forgot_password');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
    }

    public function test_mismatched_csrf_on_login_redirects_with_english_flash()
    {
        $this->enableCsrfVerification();

        $response = $this->withSession([
            '_token' => 'fresh-session-token',
            'locale' => 'en',
        ])->from('/login')->post('/log_inData', [
            '_token' => 'stale-form-token',
            'email' => 'user@example.com',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
        $response->assertSessionHas(
            'failed',
            'Your session expired. The page has been refreshed — please try again.'
        );
        $response->assertSessionHasInput('email', 'user@example.com');
        $oldInput = session()->get('_old_input', []);
        $this->assertArrayNotHasKey('password', $oldInput);
        $this->assertArrayNotHasKey('password_confirmation', $oldInput);
        $this->assertArrayNotHasKey('_token', $oldInput);
    }

    public function test_mismatched_csrf_on_login_redirects_with_arabic_flash()
    {
        $this->enableCsrfVerification();

        $response = $this->withSession([
            '_token' => 'fresh-session-token',
            'locale' => 'ar',
        ])->from('/login')->post('/log_inData', [
            '_token' => 'stale-form-token',
            'email' => 'user@example.com',
            'password' => 'secret12',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
        $response->assertSessionHas(
            'failed',
            'انتهت صلاحية الجلسة وتم تحديث الصفحة — يرجى المحاولة مرة أخرى.'
        );
    }

    public function test_missing_csrf_on_login_redirects_cleanly()
    {
        $this->enableCsrfVerification();

        $response = $this->withSession([
            '_token' => 'fresh-session-token',
            'locale' => 'en',
        ])->from('/login')->post('/log_inData', [
            'email' => 'user@example.com',
            'password' => 'secret12',
        ]);

        $response->assertStatus(302);
        $response->assertRedirect('/login');
        $response->assertSessionHas('failed');
    }

    public function test_json_request_with_mismatched_csrf_still_returns_419()
    {
        $this->enableCsrfVerification();

        $response = $this->withSession([
            '_token' => 'fresh-session-token',
            'locale' => 'en',
        ])->postJson('/log_inData', [
            '_token' => 'stale-form-token',
            'email' => 'user@example.com',
            'password' => 'secret12',
        ]);

        $response->assertStatus(419);
    }

    public function test_login_view_renders_failed_flash_banner()
    {
        $blade = file_get_contents(resource_path('views/fronted/login.blade.php'));
        $signup = file_get_contents(resource_path('views/fronted/signup.blade.php'));
        $forgot = file_get_contents(resource_path('views/fronted/forgot_password.blade.php'));

        $this->assertStringContainsString("session('failed')", $blade);
        $this->assertStringContainsString("session('failed')", $signup);
        $this->assertStringContainsString("session('failed')", $forgot);
    }

    /**
     * Laravel skips CSRF while runningUnitTests(); re-enable it for these cases.
     */
    protected function enableCsrfVerification(): void
    {
        $this->app->instance(VerifyCsrfToken::class, new class(
            $this->app,
            $this->app->make(Encrypter::class)
        ) extends VerifyCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    protected function createAuthPageSchemas(): void
    {
        Schema::dropIfExists('category');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('setting_company');

        Schema::create('category', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->string('image')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('setting_company', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('company_logo')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('twitter')->nullable();
            $table->string('linkedin')->nullable();
            $table->timestamps();
        });

        \DB::table('setting_company')->insert([
            'id' => 1,
            'company_name' => 'ShaarCo Test',
            'company_logo' => null,
            'phone' => null,
            'email' => null,
            'facebook' => null,
            'instagram' => null,
            'twitter' => null,
            'linkedin' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
