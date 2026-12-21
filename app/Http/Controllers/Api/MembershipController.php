<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MembershipResource;
use App\Models\Membership;
use App\Services\MidtransSnap;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MembershipController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'mahasiswa_id' => ['required', 'exists:mahasiswas,id'],
            'membership_plan_id' => ['required', 'exists:membership_plans,id'],
        ]);

        $membership = Membership::create([...$validated, 'status' => 'pending']);

        return response()->json([
            'success' => true,
            'message' => 'Membership dibuat dengan status pending.',
            'data' => new MembershipResource($membership->load(['mahasiswa', 'plan'])),
        ], 201);
    }

    public function show(Membership $membership)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail membership berhasil diambil.',
            'data' => new MembershipResource($membership->load(['mahasiswa', 'plan'])),
        ]);
    }

    /** Membuat order_id dan Snap token untuk membership yang masih pending. */
    public function pay(Membership $membership, MidtransSnap $snap)
    {
        if ($membership->status !== 'pending') {
            return response()->json(['success' => false,
                'message' => 'Hanya membership berstatus pending yang dapat dibayar.',
                'data' => null], 409);
        }

        $membership->load(['mahasiswa', 'plan']);
        $orderId = 'MEM-'.$membership->id.'-'.now()->timestamp;
        $membership->update(['order_id' => $orderId, 'status' => 'pending']);

        try {
            $result = $snap->createTransaction(
                $orderId,
                $membership->plan->harga,
                $membership->mahasiswa->nama,
            );
        } catch (RequestException $e) {
            Log::error('Snap token gagal dibuat', ['order_id' => $orderId, 'status' => $e->response->status()]);

            return response()->json(['success' => false,
                'message' => 'Midtrans menolak permintaan transaksi.', 'data' => null], 502);
        }

        return response()->json([
            'success' => true,
            'message' => 'Transaksi Snap berhasil dibuat. Selesaikan pembayaran lewat redirect_url.',
            'data' => [
                'order_id' => $orderId,
                'gross_amount' => $membership->plan->harga,
                'snap_token' => $result['token'] ?? null,
                'redirect_url' => $result['redirect_url'] ?? null,
            ],
        ], 201);
    }
}
