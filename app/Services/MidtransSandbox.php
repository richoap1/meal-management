<?php

namespace App\Services;

use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransSandbox
{
    // Sengaja terkunci ke Sandbox. Tidak ada fallback ke Production.
    private const BASE_URL = 'https://api.sandbox.midtrans.com';

    public function checkout(User $user): SubscriptionPayment
    {
        $this->ensureEnabled();
        $price = config('services.subscription.price', 20000);
        if (! is_numeric($price) || (int) $price < 1 || (float) $price !== (float) (int) $price) {
            throw new RuntimeException('Harga membership harus berupa rupiah bulat dan positif.');
        }

        // Kunci akun agar dua klik tidak membuat dua invoice aktif.
        $payment = DB::transaction(function () use ($user, $price) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedUser->is_subscribed) {
                throw new RuntimeException('Membership akun Anda sudah aktif.');
            }

            $pending = $lockedUser->subscriptionPayments()
                ->where('gateway', SubscriptionPayment::MIDTRANS_SANDBOX)
                ->where('status', 'pending')
                ->latest('id')->first();

            return $pending ?? $lockedUser->subscriptionPayments()->create([
                'invoice_number' => 'VEL-SBX-'.Str::upper((string) Str::ulid()),
                'method' => 'qris',
                'gateway' => SubscriptionPayment::MIDTRANS_SANDBOX,
                'gateway_status' => 'creating',
                'status' => 'pending',
                'amount' => (int) $price,
            ]);
        }, 3);

        if ($payment->gateway_qr_url) {
            return $this->sync($payment);
        }

        // Bila charge sebelumnya timeout, cek order yang sama sebelum mengirim ulang.
        if (! $payment->wasRecentlyCreated) {
            $existing = $this->getStatus($payment);
            if ($existing !== null) {
                return $this->applyVerifiedStatus($payment, $existing);
            }
        }

        try {
            $response = $this->client()->post(self::BASE_URL.'/v2/charge', [
                'payment_type' => 'qris',
                'transaction_details' => [
                    'order_id' => $payment->invoice_number,
                    'gross_amount' => (int) $payment->amount,
                ],
                'item_details' => [[
                    'id' => 'velnutri-member',
                    'price' => (int) $payment->amount,
                    'quantity' => 1,
                    'name' => 'VELNUTRI Membership Sandbox',
                ]],
                'qris' => ['acquirer' => 'airpay shopee'],
            ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Midtrans belum merespons. Klik lanjutkan invoice yang sama.');
        }

        $body = $this->json($response);
        if (! $response->successful() || ! in_array((string) ($body['status_code'] ?? ''), ['200', '201'], true)) {
            // Tidak membuat invoice baru ketika hasil charge tidak pasti.
            $existing = $this->getStatus($payment);
            if ($existing !== null) {
                return $this->applyVerifiedStatus($payment, $existing);
            }

            throw new RuntimeException('QRIS belum berhasil dibuat. Periksa Server Key dan aktivasi QRIS Sandbox, lalu lanjutkan invoice yang sama.');
        }

        return $this->applyVerifiedStatus($payment, $body);
    }

    public function sync(SubscriptionPayment $payment): SubscriptionPayment
    {
        $this->ensureEnabled();
        if ($payment->gateway !== SubscriptionPayment::MIDTRANS_SANDBOX || $payment->method !== 'qris') {
            throw new RuntimeException('Invoice ini bukan transaksi Midtrans Sandbox.');
        }

        if ($payment->status === 'approved') {
            return $payment->fresh();
        }

        $remote = $this->getStatus($payment);

        return $remote === null
            ? $payment->fresh()
            : $this->applyVerifiedStatus($payment, $remote);
    }

    private function ensureEnabled(): void
    {
        if (! config('services.midtrans_sandbox.enabled', false)
            || ! app()->environment('local', 'testing')) {
            throw new RuntimeException('Sandbox hanya boleh digunakan pada lingkungan local/testing.');
        }
    }

    private function client(): PendingRequest
    {
        $key = (string) config('services.midtrans_sandbox.server_key');
        if ($key === '') {
            throw new RuntimeException('MIDTRANS_SANDBOX_SERVER_KEY belum diisi.');
        }

        return Http::withBasicAuth($key, '')
            ->acceptJson()->asJson()
            ->connectTimeout(4)->timeout(10)
            ->withoutRedirecting();
    }

    private function json(Response $response): array
    {
        $body = $response->json();
        if (! is_array($body)) {
            throw new RuntimeException('Respons Midtrans tidak dapat dibaca. Coba lagi.');
        }

        return $body;
    }

    private function getStatus(SubscriptionPayment $payment): ?array
    {
        try {
            $response = $this->client()->get(self::BASE_URL.'/v2/'.rawurlencode($payment->invoice_number).'/status');
        } catch (ConnectionException $e) {
            throw new RuntimeException('Koneksi ke Midtrans terputus. Status belum berubah.');
        }

        $body = $this->json($response);
        if ($response->status() === 404 || (string) ($body['status_code'] ?? '') === '404') {
            return null;
        }
        if (! $response->successful()) {
            throw new RuntimeException('Pengecekan Midtrans gagal. Periksa izin Server Key dan koneksi.');
        }

        return $body;
    }

    private function applyVerifiedStatus(SubscriptionPayment $payment, array $body): SubscriptionPayment
    {
        $amount = (string) ($body['gross_amount'] ?? '');
        $transactionId = (string) ($body['transaction_id'] ?? '');
        $remoteStatus = (string) ($body['transaction_status'] ?? '');

        // Nilai IDR harus bilangan bulat, identitas dan nominal harus sama.
        if (($body['order_id'] ?? null) !== $payment->invoice_number
            || ($body['payment_type'] ?? null) !== 'qris'
            || (isset($body['currency']) && $body['currency'] !== 'IDR')
            || ! preg_match('/^[0-9]{1,12}(?:\.0{1,2})?$/D', $amount)
            || (int) $amount !== (int) $payment->amount
            || ! preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $transactionId)
            || ! in_array($remoteStatus, ['pending', 'settlement', 'expire', 'deny', 'cancel', 'failure', 'refund', 'partial_refund'], true)) {
            throw new RuntimeException('Data transaksi Midtrans tidak cocok. Membership tidak diaktifkan.');
        }

        $fraudAccepted = ! isset($body['fraud_status']) || strtolower((string) $body['fraud_status']) === 'accept';
        $settled = $remoteStatus === 'settlement'
            && (string) ($body['status_code'] ?? '') === '200'
            && $fraudAccepted;

        // Simpan URL QR resmi, bukan QR buatan dari teks.
        $qrUrl = null;
        $actions = $body['actions'] ?? [];
        $actions = is_array($actions) ? $actions : [];

        foreach (['generate-qr-code-v2', 'generate-qr-code'] as $actionName) {
            foreach ($actions as $action) {
                if (!is_array($action)) {
                    continue;
                }
                if (($action['name'] ?? '') !== $actionName) {
                    continue;
                }
                if (($action['method'] ?? '') !== 'GET') {
                    continue;
                }
                $url = $action['url'] ?? null;
                if (!is_string($url)) {
                    continue;
                }
                if (
                    str_starts_with($url, 'https://merchants-app.sbx.midtrans.com/v4/qris/') ||
                    str_starts_with($url, 'https://api.sandbox.midtrans.com/v4/qris/') ||
                    str_starts_with($url, 'https://api.sandbox.midtrans.com/v2/qris/')
                ) {
                    $qrUrl = $url;
                    break 2;
                }
            }
        }

        return DB::transaction(function () use ($payment, $transactionId, $remoteStatus, $settled, $qrUrl) {
            $user = User::query()->lockForUpdate()->findOrFail($payment->user_id);
            $current = SubscriptionPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($current->gateway !== SubscriptionPayment::MIDTRANS_SANDBOX
                || $current->method !== 'qris'
                || $current->invoice_number !== $payment->invoice_number
                || $current->amount !== $payment->amount) {
                throw new RuntimeException('Invoice telah berubah.');
            }
            if ($current->gateway_transaction_id && $current->gateway_transaction_id !== $transactionId) {
                throw new RuntimeException('Transaction ID Midtrans tidak cocok.');
            }

            // Idempotent; notifikasi berulang/lama tidak mengaktifkan ulang membership.
            if ($current->status === 'approved' || ($current->status === 'rejected' && ! $settled)) {
                return $current;
            }

            $current->gateway_transaction_id = $transactionId;
            $current->qris_reference = $transactionId;
            $current->gateway_status = $remoteStatus;
            if ($remoteStatus === 'pending') {
                $current->gateway_qr_url = $qrUrl
                    ?? $current->gateway_qr_url
                    ?? self::BASE_URL.'/v2/qris/'
                        .rawurlencode($transactionId)
                        .'/qr-code';
            }
            if ($settled) {
                $current->status = 'approved';
                $current->reviewed_at = now();
                $current->admin_note = 'Dikonfirmasi oleh Midtrans Sandbox (simulasi).';
                $user->is_subscribed = true;
                $user->save();
            } elseif (in_array($remoteStatus, ['expire', 'deny', 'cancel', 'failure', 'refund', 'partial_refund'], true)) {
                $current->status = 'rejected';
                $current->reviewed_at = now();
                $current->admin_note = 'Transaksi Sandbox tidak berhasil atau telah dikembalikan.';
            }

            $current->save();
            return $current;
        }, 3);
    }
}
