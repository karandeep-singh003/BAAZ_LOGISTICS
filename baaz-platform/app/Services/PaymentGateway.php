<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Invoice payments.
 *
 * PAYMENT_DRIVER=demo     built-in test checkout (no money moves; payment ids start with "demo_").
 * PAYMENT_DRIVER=razorpay Razorpay Orders API + Checkout.js; signature verified server-side.
 *                         Add RAZORPAY_KEY_ID / RAZORPAY_KEY_SECRET in .env to switch.
 */
class PaymentGateway
{
    public function driver(): string
    {
        $d = config('baaz.integrations.payment_driver', 'demo');

        return $d === 'razorpay' && config('baaz.integrations.razorpay.key_id') ? 'razorpay' : 'demo';
    }

    public function isDemo(): bool
    {
        return $this->driver() === 'demo';
    }

    /** Creates a payment attempt (and a Razorpay order when live). Amounts are in rupees. */
    public function start(Invoice $invoice): Payment
    {
        if ($invoice->isPaid()) {
            throw new RuntimeException('This invoice is already paid.');
        }

        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'customer_id' => $invoice->customer_id,
            'gateway' => $this->driver(),
            'amount' => $invoice->total,
            'status' => 'created',
        ]);

        if ($this->driver() === 'razorpay') {
            $cfg = config('baaz.integrations.razorpay');
            $order = Http::withBasicAuth($cfg['key_id'], $cfg['key_secret'])
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $invoice->total * 100,
                    'currency' => 'INR',
                    'receipt' => $invoice->number,
                    'notes' => ['invoice_id' => $invoice->id],
                ])->throw()->json();
            $payment->update(['order_id' => $order['id']]);
        } else {
            $payment->update(['order_id' => 'demo_order_'.Str::lower(Str::random(14))]);
        }

        return $payment;
    }

    /** Confirms a payment. Live: verifies the Razorpay HMAC signature. Demo: accepts the simulated method. */
    public function confirm(Payment $payment, array $data): Payment
    {
        if ($payment->status === 'paid') {
            return $payment;
        }

        if ($payment->gateway === 'razorpay') {
            $expected = hash_hmac('sha256', $payment->order_id.'|'.($data['razorpay_payment_id'] ?? ''), config('baaz.integrations.razorpay.key_secret'));
            if (! hash_equals($expected, (string) ($data['razorpay_signature'] ?? ''))) {
                $payment->update(['status' => 'failed', 'meta' => ['reason' => 'signature mismatch']]);
                throw new RuntimeException('Payment could not be verified.');
            }
            $paymentId = $data['razorpay_payment_id'];
            $method = $data['method'] ?? null;
        } else {
            $paymentId = 'demo_pay_'.Str::lower(Str::random(14));
            $method = in_array($data['method'] ?? '', ['upi', 'card', 'netbanking'], true) ? $data['method'] : 'upi';
        }

        DB::transaction(function () use ($payment, $paymentId, $method) {
            $payment->update(['payment_id' => $paymentId, 'method' => $method, 'status' => 'paid', 'paid_at' => now()]);
            $payment->invoice->update(['status' => 'paid', 'paid_at' => now()]);
        });

        return $payment->fresh();
    }
}
