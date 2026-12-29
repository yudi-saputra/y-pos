<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\OnboardingController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        RateLimiter::clear('budi@example.com|127.0.0.1');
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Selamat Datang')
            ->assertSee('Masuk');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->owner()->create([
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ]);

        $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kasir_can_login_and_is_redirected_to_pos(): void
    {
        $kasir = User::factory()->kasir()->create([
            'email' => 'siti@example.com',
            'password' => 'secret1',
        ]);

        $this->post('/login', [
            'email' => 'siti@example.com',
            'password' => 'secret1',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($kasir);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'budi@example.com',
                'password' => 'wrongpass',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_failed_login_keeps_remember_choice(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'budi@example.com', 'password' => 'salah123', 'remember' => '1'])
            ->assertSessionHasInput('remember', '1');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'secret1',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'budi@example.com',
                'password' => 'wrongpass',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('login'));
    }

    public function test_guest_is_redirected_to_onboarding_then_login_from_protected_route(): void
    {
        // Belum pernah lihat onboarding → onboarding dulu (cookie belum ada).
        $this->get('/')->assertRedirect(route('onboarding.index'));

        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_from_login_page(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/login')->assertRedirect();
    }
}
