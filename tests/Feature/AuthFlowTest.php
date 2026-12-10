<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Alur autentikasi: register, login, logout, proteksi admin.
 */
class AuthFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dan_user_demo_bisa_login_logout(): void
    {
        foreach ([
            'admin@demo.com' => 'admin',
            'user@demo.com' => 'user',
        ] as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get('/admin/dashboard')
                ->assertStatus($role === 'admin' ? 200 : 403);
        }
    }

    public function test_user_biasa_dilarang_akses_admin(): void
    {
        $user = User::where('email', 'user@demo.com')->firstOrFail();

        $this->actingAs($user)->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login_dari_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
    }

    public function test_register_membuat_user_role_user_dan_bisa_login(): void
    {
        $resp = $this->post('/register', [
            'name' => 'Refactor Test',
            'email' => 'refactor-test@mail.test',
            'password' => 'password-test',
            'password_confirmation' => 'password-test',
        ]);

        $resp->assertRedirect();

        $user = User::where('email', 'refactor-test@mail.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('user', $user->role);

        // login berakhir di user home (RedirectBasedRole::redirectToLogin)
        $this->post('/login', [
            'email' => 'refactor-test@mail.test',
            'password' => 'password-test',
        ])->assertRedirect();
    }

    public function test_admin_login_ignores_ajax_polling_intended_url(): void
    {
        $admin = User::where('email', 'admin@demo.com')->firstOrFail();

        // Simulasi polling telemetry saat sesi habis: harus 401 JSON dan tidak menyimpan intended URL.
        $this->getJson(route('admin.dashboard.telemetry'))
            ->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard.index'));
    }

    public function test_admin_logout_redirects_to_admin_login(): void
    {
        $admin = User::where('email', 'admin@demo.com')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_expired_admin_logout_token_mismatch_redirects_to_admin_login(): void
    {
        $request = \Illuminate\Http\Request::create('/admin/logout', 'POST');
        $request->setLaravelSession($this->app['session']->driver());
        $route = $this->app['router']->getRoutes()->getByName('admin.logout');
        $request->setRouteResolver(fn () => $route);

        $handler = app(\App\Exceptions\Handler::class);
        $response = $handler->render($request, new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.'));

        $this->assertEquals(route('admin.login'), $response->headers->get('Location'));
    }

    public function test_admin_cannot_login_via_user_login_form_even_with_correct_password(): void
    {
        $admin = User::where('email', 'admin@demo.com')->firstOrFail();

        $response = $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email']);
        $this->assertSame(trans('auth.failed'), session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_admin_login_via_user_login_form_has_same_error_as_wrong_password(): void
    {
        $admin = User::where('email', 'admin@demo.com')->firstOrFail();

        $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ]);
        $wrongPasswordMessage = session('errors')->first('email');

        $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);
        $adminCorrectPasswordMessage = session('errors')->first('email');

        $this->assertSame($wrongPasswordMessage, $adminCorrectPasswordMessage);
        $this->assertSame(trans('auth.failed'), $adminCorrectPasswordMessage);
        $this->assertGuest();
    }

    public function test_regular_user_can_still_login_via_user_login_form(): void
    {
        $user = User::where('email', 'user@demo.com')->firstOrFail();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_can_login_via_admin_login_form(): void
    {
        $admin = User::where('email', 'admin@demo.com')->firstOrFail();

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_login_throttles_after_six_failed_attempts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'throttle-admin@example.com',
            'password' => bcrypt('password123'),
        ]);
        $key = \Illuminate\Support\Str::transliterate(\Illuminate\Support\Str::lower($admin->email).'|127.0.0.1');
        \Illuminate\Support\Facades\RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => $admin->email,
                'password' => 'password123',
            ])->assertSessionHasErrors(['email']);
        }

        $response = $this->from('/login')->post('/login', [
            'email' => $admin->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Terlalu banyak percobaan login.', session('errors')->first('email'));
        $this->assertGuest();
    }
}
