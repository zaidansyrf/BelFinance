<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/login')->assertStatus(200);
    }

    public function test_keuangan_user_is_redirected_to_dashboard_after_login(): void
    {
        $user = User::factory()->keuangan()->create();

        $response = $this->post('/login', [
            'name' => $user->name,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_owner_user_is_redirected_to_beranda_after_login(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->post('/login', [
            'name' => $user->name,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('owner-beranda'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'name' => $user->name,
            'password' => 'wrong-password',
            'remember' => 'on',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors('password')
            ->assertSessionDoesntHaveErrors('name');

        $page = $this->followRedirects($response);
        $page->assertSee('id="password-error"', false)
            ->assertSee('Password yang Anda masukkan salah.')
            ->assertSee('value="'.$user->name.'"', false)
            ->assertSee('value="wrong-password"', false)
            ->assertSee('checked', false)
            ->assertDontSee('id="name-error"', false);
    }

    public function test_users_can_not_authenticate_with_invalid_username(): void
    {
        $response = $this->from('/login')->post('/login', [
            'name' => 'username-tidak-terdaftar',
            'password' => 'rahasia-lama',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors('password');

        $page = $this->followRedirects($response);
        $page->assertSee('id="name-error"', false)
            ->assertSee('Username tidak ditemukan atau tidak sesuai.')
            ->assertSee('value="username-tidak-terdaftar"', false)
            ->assertSee('value="rahasia-lama"', false)
            ->assertDontSee('id="password-error"', false);
    }

    public function test_login_validates_empty_username_and_password_below_each_field(): void
    {
        $response = $this->from('/login')->post('/login', [
            'name' => '',
            'password' => '',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['name', 'password']);

        $page = $this->followRedirects($response);
        $page->assertSee('id="name-error"', false)
            ->assertSee('Username wajib diisi.')
            ->assertSee('id="password-error"', false)
            ->assertSee('Password wajib diisi.');
    }

    public function test_login_preserves_password_when_username_is_empty(): void
    {
        $response = $this->from('/login')->post('/login', [
            'name' => '',
            'password' => 'terisi-sebelumnya',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors('name')
            ->assertSessionDoesntHaveErrors('password');

        $this->followRedirects($response)
            ->assertSee('Username wajib diisi.')
            ->assertSee('value="terisi-sebelumnya"', false);
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['name' => 'ratelimit-user-test']);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'name' => $user->name,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('password');
        }

        $response = $this->from('/login')->post('/login', [
            'name' => $user->name,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login')
            ->assertSessionHasErrors('name');

        $this->followRedirects($response)
            ->assertSee('Terlalu banyak percobaan login.');
    }

    public function test_logged_in_users_visiting_login_are_redirected_by_role(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/login')
            ->assertRedirect(route('owner-beranda'));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login-belfinance'));
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'penyusup',
            'email' => 'penyusup@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(405);

        $this->assertDatabaseMissing('users', ['name' => 'penyusup']);
    }
}
