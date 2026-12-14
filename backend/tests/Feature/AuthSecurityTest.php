<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        Schema::create('users', function ($table): void {
            $table->id();
            $table->string('nim', 20)->nullable()->unique();
            $table->string('username', 50)->nullable()->unique();
            $table->string('name', 100);
            $table->string('password');
            $table->string('role', 20);
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function ($table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_dashboard_routes_require_authentication_and_the_matching_role(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/panitia')->assertRedirect(route('login'));

        $admin = $this->createTestUser('admin', 'admin-dashboard-test');
        $panitia = $this->createTestUser('panitia', 'panitia-dashboard-test');
        $mahasiswa = $this->createTestUser('mahasiswa', 'NIM-DASHBOARD-TEST');

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Daftar Peserta Event')
            ->assertSee('admin-participant-event')
            ->assertSee('admin-edit-event-dialog')
            ->assertDontSee('check-in-verify');
        $this->get('/panitia')->assertForbidden();

        $this->actingAs($panitia)
            ->get('/panitia')
            ->assertOk()
            ->assertSee('panitia-participant-search')
            ->assertSee('panitia-participant-count')
            ->assertSee('check-in-verify')
            ->assertSee('check-in-confirm');
        $this->get('/admin')->assertForbidden();

        $this->actingAs($mahasiswa)->get('/admin')->assertForbidden();
        $this->get('/panitia')->assertForbidden();
    }

    public function test_login_accepts_student_nim_and_staff_username(): void
    {
        $student = $this->createTestUser('mahasiswa', 'NIM-LOGIN-TEST');
        $admin = $this->createTestUser('admin', 'admin-login-test');
        $panitia = $this->createTestUser('panitia', 'panitia-login-test');

        $this->postJson('/api/v1/auth/login', [
            'identifier' => $student->nim,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'mahasiswa');

        $this->postJson('/api/v1/auth/login', [
            'identifier' => $admin->username,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'admin');

        $this->postJson('/api/v1/auth/login', [
            'identifier' => $panitia->username,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'panitia');

        $this->postJson('/api/v1/auth/login', [
            'identifier' => $student->nim,
            'password' => 'incorrect-password',
        ])->assertUnauthorized();
    }

    public function test_admin_web_login_establishes_an_admin_session(): void
    {
        $admin = $this->createTestUser('admin', 'admin-web-login-test');
        $this->postJson('/login', [
            'identifier' => $admin->username,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'admin');

        $this->get('/admin')->assertOk();
        $this->get('/panitia')->assertForbidden();
    }

    public function test_panitia_web_login_establishes_a_panitia_session(): void
    {
        $panitia = $this->createTestUser('panitia', 'panitia-web-login-test');
        $this->postJson('/login', [
            'identifier' => $panitia->username,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'panitia');

        $this->get('/panitia')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_student_web_login_establishes_a_student_session(): void
    {
        $mahasiswa = $this->createTestUser('mahasiswa', 'NIM-WEB-LOGIN-TEST');
        $this->postJson('/login', [
            'identifier' => $mahasiswa->nim,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.user.role', 'mahasiswa');

        $this->get('/admin')->assertForbidden();
        $this->get('/panitia')->assertForbidden();
    }

    public function test_web_logout_revokes_the_token_and_ends_the_session(): void
    {
        $admin = $this->createTestUser('admin', 'admin-web-logout-test');
        $adminLogin = $this->postJson('/login', [
            'identifier' => $admin->username,
            'password' => 'correct-password',
        ])->assertOk();
        $adminToken = $adminLogin->json('data.token');

        $this->get('/admin')->assertOk();
        $this->withToken($adminToken)->postJson('/logout')->assertOk();
        $this->assertNull(PersonalAccessToken::findToken($adminToken));
        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => ''])->get('/admin')->assertRedirect(route('login'));
    }

    public function test_login_is_limited_to_five_attempts_per_minute(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'identifier' => 'unknown-login-test',
                'password' => 'incorrect-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', [
            'identifier' => 'unknown-login-test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_web_login_is_limited_to_five_attempts_per_minute(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/login', [
                'identifier' => 'unknown-web-login-test',
                'password' => 'incorrect-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/login', [
            'identifier' => 'unknown-web-login-test',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    private function createTestUser(string $role, string $identifier): User
    {
        $user = new User();
        $user->nim = $role === 'mahasiswa' ? $identifier : null;
        $user->username = $role === 'mahasiswa' ? null : $identifier;
        $user->name = 'Test User';
        $user->password = 'correct-password';
        $user->role = $role;
        $user->save();

        return $user;
    }
}
