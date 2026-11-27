<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Subscription lifecycle and invoicing. Payment capture is delegated to the
 * gateway; everything the platform owns — proration, invoices, tax, receipts —
 * lives here.
 */
class BillingService
{
    public function subscribe(User $user, Plan $plan, string $interval = 'monthly', ?Coupon $coupon = null, int $seats = 1): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $interval, $coupon, $seats) {
            $this->cancelExisting($user, immediately: true);

            $amount = $plan->priceFor($interval) * max(1, $seats);
            $trialDays = $plan->trial_days;

            $subscription = Subscription::create([
                'user_id'              => $user->id,
                'organization_id'      => $user->current_organization_id,
                'plan_id'              => $plan->id,
                'interval'             => $interval,
                'status'               => $trialDays > 0 ? 'trialing' : 'active',
                'amount'               => $amount,
                'currency'             => $plan->currency,
                'seats'                => $seats,
                'trial_ends_at'        => $trialDays > 0 ? now()->addDays($trialDays) : null,
                'current_period_start' => now(),
                'current_period_end'   => $interval === 'yearly' ? now()->addYear() : now()->addMonthNoOverflow(),
            ]);

            if ($trialDays === 0) {
                $this->issueInvoice($subscription, $coupon);
            }

            Log::channel('billing')->info('Subscription created', [
                'user' => $user->id, 'plan' => $plan->slug, 'interval' => $interval,
            ]);

            return $subscription;
        });
    }

    public function changePlan(Subscription $subscription, Plan $plan, string $interval): Subscription
    {
        $credit = $this->unusedCredit($subscription);

        $subscription->forceFill([
            'plan_id'              => $plan->id,
            'interval'             => $interval,
            'amount'               => $plan->priceFor($interval) * $subscription->seats,
            'current_period_start' => now(),
            'current_period_end'   => $interval === 'yearly' ? now()->addYear() : now()->addMonthNoOverflow(),
            'status'               => 'active',
        ])->save();

        $invoice = $this->issueInvoice($subscription->fresh(), null, $credit);

        Log::channel('billing')->info('Plan changed', [
            'subscription' => $subscription->uuid, 'to' => $plan->slug, 'credit' => $credit, 'invoice' => $invoice->number,
        ]);

        return $subscription->fresh();
    }

    public function cancel(Subscription $subscription, bool $atPeriodEnd = true, ?string $reason = null): Subscription
    {
        $subscription->forceFill([
            'cancel_at_period_end' => $atPeriodEnd,
            'cancelled_at'         => now(),
            'cancellation_reason'  => $reason,
            'status'               => $atPeriodEnd ? $subscription->status : 'cancelled',
            'ends_at'              => $atPeriodEnd ? $subscription->current_period_end : now(),
        ])->save();

        return $subscription;
    }

    public function resume(Subscription $subscription): Subscription
    {
        $subscription->forceFill([
            'cancel_at_period_end' => false,
            'cancelled_at'         => null,
            'cancellation_reason'  => null,
            'ends_at'              => null,
            'status'               => 'active',
        ])->save();

        return $subscription;
    }

    public function renew(Subscription $subscription): Invoice
    {
        $subscription->forceFill([
            'current_period_start' => $subscription->current_period_end,
            'current_period_end'   => $subscription->interval === 'yearly'
                ? $subscription->current_period_end->copy()->addYear()
                : $subscription->current_period_end->copy()->addMonthNoOverflow(),
            'status'               => 'active',
        ])->save();

        return $this->issueInvoice($subscription->fresh());
    }

    public function issueInvoice(Subscription $subscription, ?Coupon $coupon = null, float $credit = 0): Invoice
    {
        return DB::transaction(function () use ($subscription, $coupon, $credit) {
            $user = $subscription->user;
            $plan = $subscription->plan;
            $amount = (float) $subscription->amount;
            $discount = $coupon?->isRedeemable() ? $coupon->discountFor($amount) : 0.0;
            $discount += $credit;
            $taxRate = (float) setting('tax_rate', 0);

            $invoice = Invoice::create([
                'number'          => Invoice::nextNumber(),
                'user_id'         => $user->id,
                'organization_id' => $subscription->organization_id,
                'subscription_id' => $subscription->id,
                'status'          => 'open',
                'discount_total'  => round(min($discount, $amount), 2),
                'currency'        => $subscription->currency,
                'tax_label'       => setting('tax_label', 'VAT'),
                'tax_rate'        => $taxRate,
                'billing_address' => $user->currentOrganization?->billing_address,
                'issued_on'       => now()->toDateString(),
                'due_on'          => now()->addDays(14)->toDateString(),
            ]);

            $invoice->items()->create([
                'description' => "{$plan->name} — ".ucfirst($subscription->interval).' subscription',
                'quantity'    => $subscription->seats,
                'unit_price'  => $plan->priceFor($subscription->interval),
                'amount'      => $amount,
                'period'      => $subscription->current_period_start?->format('j M Y').' – '.$subscription->current_period_end?->format('j M Y'),
            ]);

            $invoice->recalculate();

            if ($coupon?->isRedeemable()) {
                $coupon->increment('redemption_count');
                $coupon->redemptions()->create([
                    'user_id'         => $user->id,
                    'subscription_id' => $subscription->id,
                    'discount_amount' => $invoice->discount_total,
                ]);
            }

            $user->notify(new InvoiceIssued($invoice->fresh()));

            return $invoice->fresh();
        });
    }

    public function markPaid(Invoice $invoice, string $gateway = 'stripe', ?string $reference = null): Transaction
    {
        return DB::transaction(function () use ($invoice, $gateway, $reference) {
            $invoice->forceFill([
                'status'      => 'paid',
                'amount_paid' => $invoice->total,
                'paid_at'     => now(),
            ])->save();

            return Transaction::create([
                'user_id'           => $invoice->user_id,
                'invoice_id'        => $invoice->id,
                'type'              => 'charge',
                'status'            => 'succeeded',
                'amount'            => $invoice->total,
                'currency'          => $invoice->currency,
                'gateway'           => $gateway,
                'gateway_reference' => $reference ?? 'txn_'.uniqid(),
                'processed_at'      => now(),
            ]);
        });
    }

    public function refund(Invoice $invoice, ?float $amount = null, ?string $reason = null): Transaction
    {
        $amount ??= (float) $invoice->amount_paid;

        $invoice->forceFill([
            'status' => $amount >= (float) $invoice->total ? 'refunded' : $invoice->status,
            'notes'  => trim(($invoice->notes ?? '')."\nRefunded ".currency_format($amount, $invoice->currency).($reason ? " — {$reason}" : '')),
        ])->save();

        return Transaction::create([
            'user_id'      => $invoice->user_id,
            'invoice_id'   => $invoice->id,
            'type'         => 'refund',
            'status'       => 'succeeded',
            'amount'       => $amount,
            'currency'     => $invoice->currency,
            'gateway'      => 'stripe',
            'processed_at' => now(),
        ]);
    }

    protected function unusedCredit(Subscription $subscription): float
    {
        if (! $subscription->current_period_end || $subscription->current_period_end->isPast()) {
            return 0.0;
        }

        $total = $subscription->current_period_start->diffInDays($subscription->current_period_end) ?: 1;
        $remaining = now()->diffInDays($subscription->current_period_end, false);

        return round((float) $subscription->amount * (max(0, $remaining) / $total), 2);
    }

    protected function cancelExisting(User $user, bool $immediately = false): void
    {
        $user->subscriptions()
            ->whereIn('status', ['trialing', 'active', 'past_due'])
            ->get()
            ->each(fn ($s) => $this->cancel($s, ! $immediately, 'Replaced by a new subscription'));
    }
}
