<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminPaymentController extends Controller
{
    public function index()
    {
        return view('admin.payments.index', [
            'payments' => SubscriptionPayment::with('user')->latest()->get(),
        ]);
    }

    public function update(Request $request, SubscriptionPayment $payment)
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($payment, $data) {
            $user = User::query()->lockForUpdate()->findOrFail($payment->user_id);
            $current = SubscriptionPayment::query()->lockForUpdate()->findOrFail($payment->id);

            // Pembayaran QRIS baru harus dikonfirmasi oleh Midtrans, bukan tombol admin.
            // QRIS lama yang berupa simulasi QR teks juga tidak boleh disetujui.
            abort_unless($current->method === 'bank_transfer' && $current->gateway === null
                && $current->status === 'pending', 422, 'Pembayaran ini tidak dapat direview manual.');

            $current->update([
                'status' => $data['status'],
                'admin_note' => $data['admin_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            if ($data['status'] === 'approved') {
                $user->is_subscribed = true;
                $user->save();
            }
            // Penolakan invoice pending tidak mencabut akses yang sudah sah.
        }, 3);

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function proof(SubscriptionPayment $payment)
    {
        abort_unless($payment->proof_path && Storage::disk('public')->exists($payment->proof_path), 404);
        return Storage::disk('public')->response($payment->proof_path);
    }
}
