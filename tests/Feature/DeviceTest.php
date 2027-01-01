<?php

namespace Tests\Feature;

use App\Models\DeviceSession;
use App\Models\User;
use App\Support\UserAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';

    public function test_ping_records_one_device_and_keeps_last_location(): void
    {
        $kasir = User::factory()->kasir()->create();
        $base = ['is_app' => true, 'touch' => true, 'screen' => '360x800', 'model' => 'SM-A515F'];

        $response = $this->actingAs($kasir)->withHeader('User-Agent', self::ANDROID)
            ->postJson('/device/ping', $base + ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12.6])
            ->assertNoContent();

        $this->withCookie('ypos_device', $response->getCookie('ypos_device')->getValue())
            ->withCredentials()
            ->postJson('/device/ping', ['model' => null] + $base)
            ->assertNoContent();

        $device = DeviceSession::sole();
        $this->assertSame(['HP', 'Android', 'Chrome', 'SM-A515F'], [$device->device_type, $device->os, $device->browser, $device->device_model]);
        $this->assertSame(-6.2, $device->latitude);
        $this->assertSame(13, $device->accuracy);
    }

    public function test_only_owner_sees_the_list_and_guest_cannot_ping(): void
    {
        $this->postJson('/device/ping', ['is_app' => false, 'touch' => false])->assertUnauthorized();

        $this->actingAs(User::factory()->kasir()->create())->get('/settings/devices')->assertForbidden();

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->postJson('/device/ping', ['is_app' => false, 'touch' => false]);
        $this->get('/settings/devices')->assertOk()->assertSee($owner->name)->assertSee('Belum ada');
        $this->get('/settings?tab=aplikasi')->assertOk()->assertSee('Perangkat dan Lokasi');
    }

    public function test_owner_logs_out_a_device_and_password_login_opens_it_again(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create(['password' => 'password']);
        $id = (string) \Illuminate\Support\Str::uuid();
        $device = DeviceSession::create(['user_id' => $kasir->id, 'device_id' => $id, 'device_type' => 'HP', 'os' => 'Android', 'browser' => 'Chrome', 'last_seen_at' => now()]);

        $this->actingAs($owner)->post("/settings/devices/{$device->id}/revoke")->assertRedirect();
        $this->assertNotNull($device->refresh()->revoked_at);
        $this->get('/')->assertOk(); // perangkat owner tidak ikut keluar

        $this->actingAs($kasir)->withCookie('ypos_device', $id)->get('/')->assertRedirect('/login');
        $this->assertGuest('web');

        $this->withCookie('ypos_device', $id)->post('/login', ['email' => $kasir->email, 'password' => 'password'])->assertRedirect();
        $this->assertNull($device->refresh()->revoked_at);
        $this->withCookie('ypos_device', $id)->get('/')->assertOk();
    }

    public function test_logout_others_keeps_the_current_device_and_kasir_cannot_use_it(): void
    {
        $owner = User::factory()->owner()->create();
        $id = (string) \Illuminate\Support\Str::uuid();
        $make = fn (string $deviceId) => DeviceSession::create(['user_id' => $owner->id, 'device_id' => $deviceId, 'device_type' => 'HP', 'os' => 'Android', 'browser' => 'Chrome', 'last_seen_at' => now()]);
        $mine = $make($id);
        $other = $make((string) \Illuminate\Support\Str::uuid());

        $this->actingAs(User::factory()->kasir()->create())->post('/settings/devices/revoke-others')->assertForbidden();
        $this->actingAs($owner)->withCookie('ypos_device', $id)->post('/settings/devices/revoke-others')->assertRedirect();

        $this->assertNull($mine->refresh()->revoked_at);
        $this->assertNotNull($other->refresh()->revoked_at);
    }

    public function test_ipad_posing_as_mac_is_a_tablet(): void
    {
        $this->assertSame('Tablet', UserAgent::parse('Mozilla/5.0 (Macintosh) Safari/605', true)['device_type']);
        $this->assertSame('Komputer', UserAgent::parse('Mozilla/5.0 (Macintosh) Safari/605')['device_type']);
    }
}
