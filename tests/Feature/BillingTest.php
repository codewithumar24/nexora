<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected BillingService $billing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CoreSeeder::class);
        $this->billing = app(BillingService::class);
    }

    protected function customer(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::where('slug', 'analyst')->first());

        return $user;
    }

    public function test_subscribing_creates_an_active_subscription(): void
    {
        $user = $this->customer();
        $plan = Plan::where('slug', 'growth')->first();

        $subscription = $this->billing->subscribe($user, $plan, 'monthly');

        $this->assertSame('trialing', $subscription->status);
        $this->assertSame((float) $plan->monthly_price, (float) $subscription->amount);
    }

    public function test_an_invoice_is_issued_with_correct_totals(): void
    {
        $user = $this->customer();
        $plan = Plan::where('slug', 'starter')->first();
        $plan->forceFill(['trial_days' => 0])->save();

        $subscription = $this->billing->subscribe($user, $plan, 'monthly');
        $invoice = $user->invoices()->latest()->first();

        $this->assertNotNull($invoice);
        $this->assertSame((float) $plan->monthly_price, (float) $invoice->subtotal);
        $this->assertSame('open', $invoice->status);
    }

    public function test_changing_plan_credits_the_unused_period(): void
    {
        $user = $this->customer();
        $starter = Plan::where('slug', 'starter')->first();
        $scale = Plan::where('slug', 'scale')->first();

        $subscription = $this->billing->subscribe($user, $starter, 'monthly');
        $this->billing->changePlan($subscription->fresh(), $scale, 'monthly');

        $this->assertSame($scale->id, $subscription->fresh()->plan_id);
        $this->assertGreaterThan(0, (float) $user->invoices()->latest()->first()->discount_total);
    }

    public function test_cancelling_keeps_access_to_the_period_end(): void
    {
        $user = $this->customer();
        $subscription = $this->billing->subscribe($user, Plan::where('slug', 'growth')->first(), 'monthly');

        $this->billing->cancel($subscription, atPeriodEnd: true);

        $this->assertTrue($subscription->fresh()->cancel_at_period_end);
        $this->assertNotNull($subscription->fresh()->ends_at);
    }

    public function test_marking_an_invoice_paid_records_a_transaction(): void
    {
        $user = $this->customer();
        $plan = Plan::where('slug', 'starter')->first();
        $plan->forceFill(['trial_days' => 0])->save();

        $this->billing->subscribe($user, $plan, 'monthly');
        $invoice = $user->invoices()->latest()->first();

        $this->billing->markPaid($invoice, 'stripe', 'ch_test');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('transactions', ['gateway_reference' => 'ch_test', 'type' => 'charge']);
    }
}
