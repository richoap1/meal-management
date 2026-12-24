@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-3xl font-bold text-[#173d35]">Kelola pembayaran</h1>
        <p class="mt-2 text-sm text-gray-500">Pantau Midtrans Sandbox dan histori pembayaran manual.</p>
    </div>
    @if (session('success'))
        <div role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Invoice / Pengguna</th>
                        <th class="px-5 py-3">Metode</th>
                        <th class="px-5 py-3">Nominal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Pemeriksaan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-[#173d35]">{{ $payment->invoice_number }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ $payment->user?->name ?? 'Akun tidak tersedia' }} · {{ $payment->user?->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($payment->gateway === 'midtrans_sandbox')
                                    <span class="font-semibold text-[#245b49]">QRIS Sandbox</span>
                                    <p class="mt-1 text-xs text-gray-500">Simulasi, bukan dana asli</p>
                                    <p class="mt-1 break-all text-xs text-gray-500">{{ $payment->gateway_transaction_id }}</p>
                                @elseif ($payment->method === 'qris')
                                    QRIS lama
                                @else
                                    Transfer bank (lama)
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-3 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700' => $payment->status === 'approved',
                                    'bg-red-50 text-red-700' => $payment->status === 'rejected',
                                    'bg-amber-50 text-amber-700' => $payment->status === 'pending',
                                ])>{{ ucfirst($payment->status) }}</span>
                                @if ($payment->gateway_status)
                                    <p class="mt-2 text-xs text-gray-500">{{ $payment->gateway_status }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($payment->gateway === 'midtrans_sandbox')
                                    <p class="text-xs font-semibold text-[#245b49]">Verifikasi otomatis</p>
                                @elseif ($payment->method === 'bank_transfer' && $payment->gateway === null)
                                    @if ($payment->proof_path)
                                        <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#245b49]">Lihat bukti transfer</a>
                                    @endif
                                    @if ($payment->status === 'pending')
                                        <form method="POST" action="{{ route('admin.payments.update', $payment) }}" class="mt-3 space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input name="admin_note" placeholder="Catatan opsional" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs">
                                            <div class="flex flex-wrap gap-2">
                                                <button name="status" value="approved" class="rounded-lg bg-[#173d35] px-3 py-2 text-xs font-semibold text-white">Approve</button>
                                                <button name="status" value="rejected" class="rounded-lg border border-red-300 px-3 py-2 text-xs font-semibold text-red-700">Reject</button>
                                            </div>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-500">Histori QR lama; tidak diverifikasi otomatis.</span>
                                @endif
                                @if ($payment->reviewed_at)
                                    <p class="mt-2 text-xs text-gray-500">{{ $payment->reviewed_at->format('d M Y H:i') }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-gray-500">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
