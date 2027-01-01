<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Perangkat yang pernah membuka aplikasi, satu baris per akun per perangkat. Data lokal, tidak di-sync. */
#[Fillable(['user_id', 'device_id', 'device_type', 'device_model', 'os', 'browser', 'is_app', 'screen', 'ip', 'latitude', 'longitude', 'accuracy', 'located_at', 'last_seen_at', 'revoked_at'])]
class DeviceSession extends Model
{
    protected $casts = [
        'is_app' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'located_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public const COOKIE = 'ypos_device';

    /** UUID perangkat yang sedang meminta; sesi diutamakan supaya menghapus cookie saja tidak cukup. */
    public static function currentId(Request $request): ?string
    {
        $id = (string) (($request->hasSession() ? $request->session()->get(self::COOKIE) : null) ?? $request->cookie(self::COOKIE));

        return Str::isUuid($id) ? $id : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
