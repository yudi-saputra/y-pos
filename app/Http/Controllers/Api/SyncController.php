<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function __construct(private readonly SyncService $sync) {}

    /**
     * POST /api/v1/sync/push — terima batch operasi outbox.
     */
    public function push(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'max:64'],
            'operations' => ['required', 'array', 'max:200'],
            'operations.*.uuid' => ['required', 'string', 'max:64'],
            'operations.*.entity' => ['required', 'string', 'max:40'],
            'operations.*.entity_uuid' => ['nullable', 'string', 'max:64'],
            'operations.*.action' => ['nullable', 'string', 'max:16'],
            'operations.*.payload' => ['nullable', 'array'],
        ], [
            'operations.required' => 'Daftar operasi wajib dikirim.',
            'operations.max' => 'Maksimal 200 operasi per push.',
            'operations.*.uuid.required' => 'Setiap operasi wajib punya uuid.',
            'operations.*.entity.required' => 'Setiap operasi wajib punya entity.',
        ]);

        $deviceId = $data['device_id'] ?? $request->header('X-Device-Id', 'unknown');

        // Ambil operations asli (validate() hanya mengembalikan key yang ada di rules).
        $results = $this->sync->push($request->input('operations', []), $request->user(), $deviceId);

        return response()->json([
            'data' => [
                'results' => $results,
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/v1/sync/pull?since=<iso8601>&device_id=<id>
     */
    public function pull(Request $request): JsonResponse
    {
        $since = $request->query('since');

        return response()->json([
            'data' => $this->sync->pull($request->user(), is_string($since) ? $since : null),
        ]);
    }
}
