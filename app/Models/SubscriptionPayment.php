<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    public const MIDTRANS_SANDBOX = 'midtrans_sandbox';

    protected $fillable = [
        'user_id', 'invoice_number', 'method', 'amount', 'proof_path',
        'qris_reference', 'status', 'admin_note', 'reviewed_at',
        'gateway', 'gateway_status', 'gateway_transaction_id', 'gateway_qr_url',
    ];

    protected $casts = ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
