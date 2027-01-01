<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DeviceSession;
use App\Support\UserAgent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Perangkat dan lokasi: dicatat saat aplikasi dibuka, daftarnya hanya untuk owner. */
class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        return view('settings.devices', [
            'devices' => DeviceSession::query()->with('user:id,name,role')->latest('last_seen_at')->limit(50)->get(),
            'currentId' => DeviceSession::currentId($request),
        ]);
    }

    public function logout(Request $request, DeviceSession $device): RedirectResponse
    {
        if ($this->isCurrent($request, $device)) {
            return back()->with('status', 'Untuk perangkat ini, pakai tombol Keluar di tab Aplikasi.');
        }

        $device->update(['revoked_at' => now()]);

        return back()->with('status', 'Perangkat '.$device->user->name.' dikeluarkan.');
    }

    public function logoutOthers(Request $request): RedirectResponse
    {
        $count = DeviceSession::query()->whereNull('revoked_at')->get()
            ->reject(fn (DeviceSession $device) => $this->isCurrent($request, $device))
            ->each(fn (DeviceSession $device) => $device->update(['revoked_at' => now()]))
            ->count();

        return back()->with('status', $count.' perangkat dikeluarkan.');
    }

    private function isCurrent(Request $request, DeviceSession $device): bool
    {
        return $device->user_id === $request->user()->id && $device->device_id === DeviceSession::currentId($request);
    }

    public function ping(Request $request): Response
    {
        $data = $request->validate([
            'is_app' => ['required', 'boolean'],
            'touch' => ['required', 'boolean'],
            'screen' => ['nullable', 'string', 'max:20'],
            'model' => ['nullable', 'string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $deviceId = DeviceSession::currentId($request);

        if ($deviceId === null) {
            $deviceId = (string) Str::uuid();
            Cookie::queue(Cookie::forever(DeviceSession::COOKIE, $deviceId));
        }

        if ($request->hasSession()) {
            $request->session()->put(DeviceSession::COOKIE, $deviceId);
        }

        $values = [
            ...UserAgent::parse((string) $request->userAgent(), $request->boolean('touch')),
            'is_app' => $request->boolean('is_app'),
            'screen' => $data['screen'] ?? null,
            'ip' => $request->ip(),
            'last_seen_at' => now(),
        ];

        // Model HP hanya dikirim sebagian browser; jangan timpa dengan kosong.
        if (filled($data['model'] ?? null)) {
            $values['device_model'] = $data['model'];
        }

        // Tanpa izin lokasi, titik terakhir dibiarkan apa adanya.
        if (isset($data['latitude'], $data['longitude'])) {
            $values += [
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'accuracy' => isset($data['accuracy']) ? (int) round((float) $data['accuracy']) : null,
                'located_at' => now(),
            ];
        }

        DeviceSession::updateOrCreate(['user_id' => $request->user()->id, 'device_id' => $deviceId], $values);

        return response()->noContent();
    }
}
