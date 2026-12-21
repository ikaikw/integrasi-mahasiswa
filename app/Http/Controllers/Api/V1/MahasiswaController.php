<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Middleware\IdempotencyGuard;
use App\Http\Requests\StoreMahasiswaRequest;
use App\Http\Requests\UpdateMahasiswaRequest;
use App\Http\Resources\MahasiswaResource;
use App\Models\IdempotencyKey;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MahasiswaController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware(IdempotencyGuard::class, only: ['store'])];
    }

    public function index(Request $request)
    {
        $perPage = min(max((int) $request->query('per_page', 5), 1), 50);
        $mahasiswa = Mahasiswa::query()
            ->when($request->filled('jurusan'),
                fn ($q) => $q->where('jurusan', $request->jurusan))
            ->when($request->filled('angkatan'),
                fn ($q) => $q->where('angkatan', $request->angkatan))
            ->when($request->filled('search'),
                fn ($q) => $q->where(function ($sub) use ($request) {
                    $sub->where('nim', 'like', '%'.$request->search.'%')
                        ->orWhere('nama', 'like', '%'.$request->search.'%');
                }))
            ->orderBy('nim')->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Daftar mahasiswa berhasil diambil.',
            'data' => MahasiswaResource::collection($mahasiswa->items()),
            'meta' => [
                'current_page' => $mahasiswa->currentPage(),
                'per_page' => $mahasiswa->perPage(),
                'total' => $mahasiswa->total(),
                'last_page' => $mahasiswa->lastPage(),
            ],
        ]);
    }

    public function show(Mahasiswa $mahasiswa)
    {
        return response()->json(['success' => true,
            'message' => 'Detail mahasiswa berhasil diambil.',
            'data' => new MahasiswaResource($mahasiswa)]);
    }

    public function store(StoreMahasiswaRequest $request)
    {
        $mahasiswa = Mahasiswa::create($request->validated());
        $body = ['success' => true, 'message' => 'Mahasiswa berhasil ditambahkan.',
            'data' => (new MahasiswaResource($mahasiswa))->resolve()];
        IdempotencyKey::create(['key' => $request->header('Idempotency-Key'),
            'request_hash' => $request->attributes->get('idempotency_hash'),
            'response_body' => $body, 'status_code' => 201]);

        return response()->json($body, 201)->header('Idempotency-Replayed', 'false');
    }

    public function update(UpdateMahasiswaRequest $request, Mahasiswa $mahasiswa)
    {
        $mahasiswa->update($request->validated());
        return response()->json(['success' => true,
            'message' => 'Mahasiswa berhasil diperbarui.',
            'data' => new MahasiswaResource($mahasiswa->fresh())]);
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $mahasiswa->delete();
        return response()->json(['success' => true,
            'message' => 'Mahasiswa berhasil dihapus.', 'data' => null]);
    }
}
