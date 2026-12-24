<?php

namespace App\Console\Commands;

use App\Models\SubscriptionPayment;
use App\Services\MidtransSandbox;
use Illuminate\Console\Command;
use RuntimeException;

class SyncSandboxMembership extends Command
{
    protected $signature = 'membership:sync-sandbox';
    protected $description = 'Periksa pembayaran membership Sandbox yang masih pending';

    public function handle(MidtransSandbox $midtrans): int
    {
        $checked = 0;
        $approved = 0;
        $errors = 0;

        SubscriptionPayment::query()
            ->where('gateway', SubscriptionPayment::MIDTRANS_SANDBOX)
            ->where('status', 'pending')
            ->chunkById(50, function ($payments) use ($midtrans, &$checked, &$approved, &$errors) {
                foreach ($payments as $payment) {
                    $checked++;
                    try {
                        if ($midtrans->sync($payment)->status === 'approved') {
                            $approved++;
                        }
                    } catch (RuntimeException $e) {
                        $errors++;
                        $this->warn('Belum dapat memeriksa invoice '.$payment->invoice_number);
                    }
                }
            });

        $this->info("Diperiksa: {$checked}; disetujui: {$approved}; gagal diperiksa: {$errors}.");

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
