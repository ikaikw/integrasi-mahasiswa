<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Signature: SHA-512 dari order_id + status_code + gross_amount + Server Key.
        $expected = hash('sha512',
            $request->input('order_id').
            $request->input('status_code').
            $request->input('gross_amount').
            config('services.midtrans.server_key'));

        if (! hash_equals($expected, (string) $request->input('signature_key'))) {
            Log::warning('Notifikasi Midtrans ditolak: signature tidak valid',
                ['order_id' => $request->input('order_id')]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // 2. Cari membership. order_id tidak dikenal berarti error, tidak ada data yang berubah.
        $membership = Membership::with('plan')->where('order_id', $request->input('order_id'))->first();
        if (! $membership) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // 3. Jumlah bayar harus sama dengan harga paket di database.
        if ((int) round((float) $request->input('gross_amount')) !== $membership->plan->harga) {
            Log::warning('Notifikasi Midtrans ditolak: gross_amount tidak cocok',
                ['order_id' => $membership->order_id]);

            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        // 4. Pembayaran dianggap sukses hanya untuk settlement, atau capture dengan fraud_status accept.
        $status = $request->input('transaction_status');
        $fraud = $request->input('fraud_status', 'accept');
        $paid = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
        if (! $paid) {
            return response()->json(['message' => 'Notification acknowledged, no activation']);
        }

        // 5. Idempotent: baris dikunci, notifikasi kedua tidak mengaktifkan atau memperpanjang lagi.
        $activated = DB::transaction(function () use ($membership) {
            $locked = Membership::whereKey($membership->id)->lockForUpdate()->first();
            if ($locked->status === 'active') {
                return false;
            }
            $locked->update([
                'status' => 'active',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays($membership->plan->durasi_hari)->toDateString(),
            ]);

            return true;
        });

        return response()->json([
            'message' => $activated ? 'Notification processed' : 'Notification already processed',
        ]);
    }
}
