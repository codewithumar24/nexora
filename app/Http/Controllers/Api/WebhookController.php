<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(protected BillingService $billing) {}

    public function stripe(Request $request)
    {
        if (! $this->signatureIsValid($request)) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = $request->input('type');
        $object = $request->input('data.object', []);

        Log::channel('billing')->info('Stripe webhook', ['event' => $event]);

        match ($event) {
            'invoice.payment_succeeded' => $this->handlePaid($object),
            'invoice.payment_failed'    => $this->handleFailed($object),
            'customer.subscription.deleted' => $this->handleCancelled($object),
            default => null,
        };

        return response()->json(['received' => true]);
    }

    protected function handlePaid(array $object): void
    {
        $invoice = Invoice::where('number', $object['number'] ?? null)->first();

        if ($invoice && $invoice->status !== 'paid') {
            $this->billing->markPaid($invoice, 'stripe', $object['id'] ?? null);
        }
    }

    protected function handleFailed(array $object): void
    {
        Subscription::where('stripe_subscription_id', $object['subscription'] ?? null)
            ->update(['status' => 'past_due']);
    }

    protected function handleCancelled(array $object): void
    {
        Subscription::where('stripe_subscription_id', $object['id'] ?? null)
            ->update(['status' => 'cancelled', 'cancelled_at' => now(), 'ends_at' => now()]);
    }

    protected function signatureIsValid(Request $request): bool
    {
        $secret = config('services.stripe.webhook_secret');

        if (! $secret) {
            return app()->environment('local');
        }

        $header = (string) $request->header('Stripe-Signature');
        parse_str(str_replace(',', '&', $header), $parts);

        $expected = hash_hmac('sha256', ($parts['t'] ?? '').'.'.$request->getContent(), $secret);

        return hash_equals($expected, $parts['v1'] ?? '');
    }
}
