<?php

namespace Tests\Feature;

use App\Http\Controllers\Web\OnboardingController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_onboarding_renders_five_slides_with_dots(): void
    {
        $html = $this->get('/onboarding')->assertOk()->getContent();

        $this->assertSame(5, substr_count($html, 'data-onboarding-slide='));
        $this->assertSame(5, substr_count($html, 'data-onboarding-dot='));
        $this->assertStringContainsString('Lanjut', $html);
        $this->assertStringContainsString('Lewati', $html);
    }

    public function test_complete_sets_cookie_and_redirects_to_login(): void
    {
        $this->post('/onboarding/complete')
            ->assertRedirect(route('login'))
            ->assertCookie(OnboardingController::COOKIE, '1');

        $this->assertGuest();
    }

    public function test_onboarding_is_skipped_when_cookie_is_present(): void
    {
        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/onboarding')
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_sent_to_onboarding_before_login(): void
    {
        $this->get('/')->assertRedirect(route('onboarding.index'));
    }

    public function test_guest_with_cookie_goes_straight_to_login(): void
    {
        $this->withCookie(OnboardingController::COOKIE, '1')
            ->get('/')
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_from_onboarding(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/onboarding')
            ->assertRedirect(route('pos.index'));
    }

    public function test_login_still_goes_straight_to_pos(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ]);

        $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'secret1',
        ])->assertRedirect(route('pos.index'));

        $this->assertAuthenticatedAs($user);
    }
}
