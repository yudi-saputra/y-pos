<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Log operasi sync dari klien (ERD §2.19 `sync_log`). Satu baris per operasi outbox.
 */
#[Fillable(['uuid', 'device_id', 'user_id', 'entity', 'entity_uuid', 'action', 'payload', 'status', 'error', 'applied_at'])]
class SyncLog extends Model
{
    /** ERD §2.19 — nama tabel tunggal `sync_log`, hanya punya created_at. */
    protected $table = 'sync_log';

    public const UPDATED_AT = null;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'applied_at' => 'datetime',
        ];
    }
}
