<?php

namespace Tests\Feature;

use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransSandboxMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.subscription.price' => 20000,
            'services.midtrans_sandbox.enabled' => true,
            'services.midtrans_sandbox.server_key' => 'TEST-server-key',
            'services.midtrans_sandbox.signature_secret_key' => 'test-signature-secret',
        ]);
        Http::preventStrayRequests();
    }

    private function pending(User $user): SubscriptionPayment
    {
        return $user->subscriptionPayments()->create([
            'invoice_number' => 'VEL-SBX-TEST-'.$user->id,
            'method' => 'qris',
            'gateway' => SubscriptionPayment::MIDTRANS_SANDBOX,
            'gateway_status' => 'pending',
            'status' => 'pending',
            'amount' => 20000,
            'gateway_transaction_id' => 'test-id-'.$user->id,
            'gateway_qr_url' => 'https://api.sandbox.midtrans.com/v2/qris/test-id-'.$user->id.'/qr-code',
        ]);
    }

    private function remote(SubscriptionPayment $payment, string $status = 'settlement', string $amount = '20000.00'): array
    {
        return [
            'order_id' => $payment->invoice_number,
            'transaction_id' => $payment->gateway_transaction_id,
            'payment_type' => 'qris',
            'currency' => 'IDR',
            'gross_amount' => $amount,
            'transaction_status' => $status,
            'status_code' => $status === 'settlement' ? '200' : ($status === 'pending' ? '201' : '202'),
            'fraud_status' => 'accept',
        ];
    }

    public function test_checkout_creates_pending_invoice_with_server_price(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => function ($request) {
                return Http::response([
                    'order_id' => $request['transaction_details']['order_id'],
                    'transaction_id' => 'test-checkout-id',
                    'payment_type' => 'qris',
                    'currency' => 'IDR',
                    'gross_amount' => '20000.00',
                    'transaction_status' => 'pending',
                    'status_code' => '201',
                    'fraud_status' => 'accept',
                    'actions' => [[
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/test-checkout-id/qr-code',
                    ]],
                ], 201);
            },
        ]);

        // Harga yang dikirim browser harus diabaikan.
        $this->actingAs($user)->post(route('membership.upgrade'), ['amount' => 1])
            ->assertRedirect(route('membership.index'));
        $payment = $user->subscriptionPayments()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('20000.00', $payment->amount);
        $this->assertNotEmpty($payment->gateway_qr_url);
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
        Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === 20000);
    }

    public function test_settlement_activates_membership_only_once(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment), 200)]);

        $url = route('membership.payment.status', $payment);
        $this->actingAs($user)->postJson($url)->assertOk()->assertJsonPath('status', 'approved');
        $firstReview = $payment->fresh()->reviewed_at;
        $this->postJson($url)->assertOk()->assertJsonPath('is_subscribed', true);
        Http::assertSentCount(1);
        $this->assertTrue((bool) $user->fresh()->is_subscribed);
        $this->assertEquals($firstReview, $payment->fresh()->reviewed_at);
    }

    public function test_pending_payment_does_not_activate(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment, 'pending'), 200)]);
        $this->actingAs($user)->postJson(route('membership.payment.status', $payment))
            ->assertOk()->assertJsonPath('status', 'pending');
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_wrong_amount_does_not_activate(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment, 'settlement', '1.00'), 200)]);
        $this->actingAs($user)->postJson(route('membership.payment.status', $payment))->assertStatus(503);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_expired_payment_is_rejected(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment, 'expire'), 200)]);
        $this->actingAs($user)->postJson(route('membership.payment.status', $payment))
            ->assertOk()->assertJsonPath('status', 'rejected');
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_another_user_cannot_check_invoice(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $payment = $this->pending($owner);
        $this->actingAs($other)->postJson(route('membership.payment.status', $payment))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_forged_webhook_is_rejected(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        $this->postJson('/api/payments/midtrans-sandbox/webhook', [
            'order_id' => $payment->invoice_number, 'status_code' => '200',
            'gross_amount' => '20000.00', 'signature_key' => str_repeat('0', 128),
        ])->assertUnauthorized();
        Http::assertNothingSent();
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_signed_webhook_rechecks_remote_status(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment, 'pending'), 200)]);
        $this->postJson('/api/payments/midtrans-sandbox/webhook', [
            'order_id' => $payment->invoice_number, 'status_code' => '200',
            'gross_amount' => '20000.00',
            'signature_key' => hash('sha512', $payment->invoice_number.'200'.'20000.00'.'test-signature-secret'),
        ])->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_admin_cannot_approve_sandbox_invoice_manually(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($owner);
        $this->actingAs($admin)->putJson(route('admin.payments.update', $payment), ['status' => 'approved'])->assertStatus(422);
        $this->assertFalse((bool) $owner->fresh()->is_subscribed);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_duplicate_checkout_reuses_pending_invoice(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment, 'pending'), 200)]);
        $this->actingAs($user)->post(route('membership.upgrade'))->assertRedirect(route('membership.index'));
        $this->assertSame(1, $user->subscriptionPayments()->count());
        Http::assertSent(fn ($request) => $request->method() === 'GET');
        Http::assertSentCount(1);
    }

    public function test_fraud_challenge_does_not_activate(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        $remote = $this->remote($payment);
        $remote['fraud_status'] = 'challenge';
        Http::fake(['*' => Http::response($remote, 200)]);
        $this->actingAs($user)->postJson(route('membership.payment.status', $payment))
            ->assertOk()->assertJsonPath('status', 'pending');
        $this->assertFalse((bool) $user->fresh()->is_subscribed);
    }

    public function test_console_sync_activates_without_browser(): void
    {
        $user = User::factory()->create(['is_subscribed' => false]);
        $payment = $this->pending($user);
        Http::fake(['*' => Http::response($this->remote($payment), 200)]);
        $this->artisan('membership:sync-sandbox')->assertSuccessful();
        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertTrue((bool) $user->fresh()->is_subscribed);
    }

}
