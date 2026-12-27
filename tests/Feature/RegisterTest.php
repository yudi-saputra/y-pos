<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat Akun Y-POS')
            ->assertSee('Daftar');
    }

    public function test_user_can_register_as_owner_with_business_setting(): void
    {
        $response = $this->post('/register', [
            'name' => 'Toko Skincare Budi',
            'email' => 'budi@example.com',
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
            'phone' => '08123456789',
        ]);

        $response->assertRedirect(route('pos.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_OWNER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->business_id);
        $this->assertNotNull($user->uuid);

        $business = BusinessSetting::find($user->business_id);
        $this->assertNotNull($business);
        $this->assertSame('Toko Skincare Budi', $business->name);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'budi@example.com']);

        $this->post('/register', [
            'name' => 'Toko Lain',
            'email' => 'budi@example.com',
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->post('/register', [
            'name' => 'Toko Lain',
            'email' => 'budi@example.com',
            'password' => 'secret1',
            'password_confirmation' => 'other1',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_minimum_length(): void
    {
        $this->post('/register', [
            'name' => 'Toko Lain',
            'email' => 'budi@example.com',
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/register', [
            'name' => 'Toko Tanpa WA',
            'email' => 'nowa@example.com',
            'password' => 'secret1',
            'password_confirmation' => 'secret1',
        ])->assertRedirect(route('pos.index'));

        $this->assertNull(User::where('email', 'nowa@example.com')->value('phone'));
    }

    public function test_authenticated_user_is_redirected_from_guest_route(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/register')->assertRedirect();
    }
}
