<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Services\MidtransSandbox;
use Illuminate\Http\Request;
use RuntimeException;

class MembershipController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->subscriptionPayments()
            ->where('gateway', SubscriptionPayment::MIDTRANS_SANDBOX);

        $payment = (clone $query)->where('status', 'pending')->latest('id')->first()
            ?? $query->latest('id')->first();

        return view('membership.index', [
            'payment' => $payment,
            'price' => (int) config('services.subscription.price', 20000),
            'isSubscribed' => (bool) $request->user()->is_subscribed,
            'sandboxEnabled' => (bool) config('services.midtrans_sandbox.enabled', false) && app()->environment('local', 'testing'),
        ]);
    }

    public function submit(Request $request, MidtransSandbox $midtrans)
    {
        if ($request->user()->is_subscribed) {
            return redirect()->route('membership.index')->with('success', 'Membership sudah aktif.');
        }

        try {
            $payment = $midtrans->checkout($request->user());
        } catch (RuntimeException $e) {
            // Pesan generik: jangan tampilkan kredensial atau respons mentah API.
            return redirect()->route('membership.index')
                ->with('error', 'Pembayaran belum dapat diproses. Periksa konfigurasi Sandbox atau coba lanjutkan invoice yang sama.');
        }

        return redirect()->route('membership.index')->with('success',
            $payment->status === 'approved' ? 'Membership sudah aktif.' : 'Invoice Sandbox siap diperiksa.');
    }

    public function paymentStatus(Request $request, SubscriptionPayment $payment, MidtransSandbox $midtrans)
    {
        abort_unless((int) $payment->user_id === (int) $request->user()->id
            && $payment->gateway === SubscriptionPayment::MIDTRANS_SANDBOX, 404);

        try {
            $payment = $midtrans->sync($payment);
        } catch (RuntimeException $e) {
            return response()->json(['message' => 'Status belum dapat diperiksa. Coba lagi.'], 503);
        }

        return response()->json([
            'status' => $payment->status,
            'gateway_status' => $payment->gateway_status,
            'has_qr' => (bool) $payment->gateway_qr_url,
            'is_subscribed' => (bool) $request->user()->fresh()->is_subscribed,
        ])->header('Cache-Control', 'no-store');
    }

    // Endpoint lama planner tetap tersedia, tidak boleh mengaktifkan member lewat client.
    public function update(Request $request)
    {
        return response()->json(['status' => 'error', 'message' => 'Membership aktif setelah Midtrans mengonfirmasi pembayaran.'], 403);
    }

    public function show(Request $request)
    {
        $subscribed = (bool) $request->user()?->is_subscribed;
        return response()->json([
            'is_subscribed' => $subscribed,
            'plan' => $subscribed ? 'Weekly Member' : 'Daily Plan',
        ])->header('Cache-Control', 'no-store');
    }

    public function upgrade(Request $request, MidtransSandbox $midtrans)
    {
        return $this->submit($request, $midtrans);
    }
}
