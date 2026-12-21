<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MidtransSnap
{
    /** Meminta Snap token ke Midtrans. Harga dikirim dari server, bukan dari client. */
    public function createTransaction(string $orderId, int $grossAmount, string $customerName): array
    {
        $response = Http::withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post(config('services.midtrans.snap_url'), [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => ['first_name' => $customerName],
            ]);

        $response->throw();

        return $response->json();
    }
}
