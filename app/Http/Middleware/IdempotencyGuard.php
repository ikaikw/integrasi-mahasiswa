<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        if (! $key) {
            return response()->json(['success' => false,
                'message' => 'Header Idempotency-Key wajib diisi.', 'data' => null], 400);
        }

        // Dijalankan sebelum FormRequest: NIM yang sudah tersimpan akan ditolak aturan unique.
        $hash = hash('sha256', json_encode($request->only(['nim', 'nama', 'angkatan', 'jurusan'])));

        $saved = IdempotencyKey::where('key', $key)->first();
        if ($saved) {
            if ($saved->request_hash !== $hash) {
                return response()->json(['success' => false,
                    'message' => 'Idempotency-Key telah dipakai untuk payload berbeda.',
                    'data' => null], 409);
            }
            return response()->json($saved->response_body, $saved->status_code)
                ->header('Idempotency-Replayed', 'true');
        }

        $request->attributes->set('idempotency_hash', $hash);
        return $next($request);
    }
}
