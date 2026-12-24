<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Services\MidtransSandbox;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request, MidtransSandbox $midtrans)
    {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'status_code' => ['required', 'string', 'max:3'],
            'gross_amount' => ['required', 'string', 'max:32'],
            'signature_key' => ['required', 'string', 'size:128'],
        ]);

        // Midtrans menggunakan Signature Secret Key terpisah sejak 28 Oktober 2026.
        $secret = (string) config('services.midtrans_sandbox.signature_secret_key');
        if ($secret === '') {
            return response()->json(['message' => 'Webhook belum dikonfigurasi.'], 503);
        }

        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$secret);
        if (! hash_equals($expected, strtolower($data['signature_key']))) {
            return response()->json(['message' => 'Signature tidak valid.'], 401);
        }

        $payment = SubscriptionPayment::query()
            ->where('invoice_number', $data['order_id'])
            ->where('gateway', SubscriptionPayment::MIDTRANS_SANDBOX)
            ->first();

        if (! $payment) {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        try {
            // Tidak menggunakan status dari payload webhook untuk memberi akses.
            // Ambil status terkini secara langsung dari Midtrans dengan Server Key.
            $midtrans->sync($payment);
        } catch (RuntimeException $e) {
            return response()->json(['message' => 'Verifikasi belum berhasil.'], 503);
        }

        return response()->json(['received' => true]);
    }
}
