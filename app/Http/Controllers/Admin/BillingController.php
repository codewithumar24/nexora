<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Services\BillingService;
use App\Services\ExportService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function __construct(
        protected BillingService $billing,
        protected ExportService $exports,
    ) {}

    public function overview(Request $request)
    {
        [$from, $to] = range_to_dates($request->query('range', '30d'));

        return view('admin.billing.overview', [
            'mrr'            => Subscription::where('status', 'active')->get()
                                   ->sum(fn ($s) => $s->interval === 'yearly' ? (float) $s->amount / 12 : (float) $s->amount),
            'arr'            => Subscription::where('status', 'active')->sum('amount'),
            'collected'      => (float) Invoice::where('status', 'paid')->whereBetween('paid_at', [$from, $to->copy()->endOfDay()])->sum('total'),
            'outstanding'    => (float) Invoice::where('status', 'open')->sum('total'),
            'overdueCount'   => Invoice::overdue()->count(),
            'refunded'       => (float) Transaction::where('type', 'refund')->whereBetween('created_at', [$from, $to->copy()->endOfDay()])->sum('amount'),
            'byPlan'         => Plan::withCount(['subscriptions' => fn ($q) => $q->where('status', 'active')])->get(),
            'trials'         => Subscription::where('status', 'trialing')->with('user', 'plan')->latest()->limit(10)->get(),
            'recentInvoices' => Invoice::with('user')->latest('issued_on')->limit(12)->get(),
            'range'          => $request->query('range', '30d'),
        ]);
    }

    /* ---------------- Plans ---------------- */

    public function plans()
    {
        return view('admin.billing.plans', [
            'plans' => Plan::withCount('subscriptions')->with('features')->orderBy('sort_order')->get(),
        ]);
    }

    public function storePlan(Request $request)
    {
        $data = $this->planRules($request);

        $plan = Plan::create($data);
        $this->syncFeatures($plan, $request->input('features', []));

        return back()->with('success', __('admin.plan_created', ['name' => $plan->name]));
    }

    public function updatePlan(Request $request, Plan $plan)
    {
        $plan->update($this->planRules($request, $plan));
        $this->syncFeatures($plan, $request->input('features', []));

        return back()->with('success', __('admin.plan_updated'));
    }

    public function destroyPlan(Plan $plan)
    {
        abort_if($plan->subscriptions()->whereIn('status', ['active', 'trialing'])->exists(), 422, __('admin.plan_in_use'));

        $plan->delete();

        return back()->with('success', __('admin.plan_deleted'));
    }

    /* ---------------- Subscriptions ---------------- */

    public function subscriptions(Request $request)
    {
        return view('admin.billing.subscriptions', [
            'subscriptions' => Subscription::with('user', 'plan')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('plan'), fn ($q, $p) => $q->whereHas('plan', fn ($x) => $x->where('slug', $p)))
                ->when($request->query('q'), fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->search($term)))
                ->latest()->paginate(20)->withQueryString(),
            'plans' => Plan::orderBy('sort_order')->get(),
        ]);
    }

    public function cancelSubscription(Request $request, Subscription $subscription)
    {
        $this->billing->cancel($subscription, $request->boolean('at_period_end', true), $request->input('reason', 'Cancelled by administrator'));

        return back()->with('success', __('billing.cancelled'));
    }

    public function extendTrial(Request $request, Subscription $subscription)
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', 'min:1', 'max:90']])['days'];

        $subscription->forceFill([
            'trial_ends_at' => ($subscription->trial_ends_at ?? now())->addDays($days),
            'status'        => 'trialing',
        ])->save();

        return back()->with('success', __('admin.trial_extended', ['days' => $days]));
    }

    /* ---------------- Invoices ---------------- */

    public function invoices(Request $request)
    {
        return view('admin.billing.invoices', [
            'invoices' => Invoice::with('user')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('q'), fn ($q, $t) => $q->where('number', 'like', "%{$t}%")->orWhereHas('user', fn ($u) => $u->search($t)))
                ->when($request->query('overdue'), fn ($q) => $q->overdue())
                ->latest('issued_on')->paginate(25)->withQueryString(),
            'totals' => [
                'open' => (float) Invoice::where('status', 'open')->sum('total'),
                'paid' => (float) Invoice::where('status', 'paid')->sum('total'),
            ],
        ]);
    }

    public function showInvoice(Invoice $invoice)
    {
        return view('admin.billing.invoice', ['invoice' => $invoice->load('items', 'transactions', 'user')]);
    }

    public function markInvoicePaid(Request $request, Invoice $invoice)
    {
        $this->billing->markPaid($invoice, $request->input('gateway', 'manual'), $request->input('reference'));

        return back()->with('success', __('admin.invoice_marked_paid', ['number' => $invoice->number]));
    }

    public function refundInvoice(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01', 'max:'.$invoice->amount_paid],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->billing->refund($invoice, $data['amount'] ?? null, $data['reason'] ?? null);

        return back()->with('success', __('admin.invoice_refunded'));
    }

    public function exportInvoices(Request $request)
    {
        $this->exports->queue($request->user(), 'invoices', $request->query('format', 'csv'), $request->only(['status', 'from', 'to']));

        return redirect()->route('admin.exports.index')->with('success', __('admin.export_queued'));
    }

    /* ---------------- Coupons ---------------- */

    public function coupons()
    {
        return view('admin.billing.coupons', ['coupons' => Coupon::withCount('redemptions')->latest()->get()]);
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'code'            => ['required', 'string', 'max:32', 'unique:coupons,code'],
            'description'     => ['nullable', 'string', 'max:180'],
            'type'            => ['required', 'in:percent,fixed'],
            'value'           => ['required', 'numeric', 'min:0.01'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'starts_at'       => ['nullable', 'date'],
            'expires_at'      => ['nullable', 'date', 'after:starts_at'],
        ]);

        Coupon::create($data + ['code' => strtoupper($data['code'])]);

        return back()->with('success', __('admin.coupon_created'));
    }

    public function toggleCoupon(Coupon $coupon)
    {
        $coupon->forceFill(['is_active' => ! $coupon->is_active])->save();

        return back()->with('success', __('admin.coupon_toggled'));
    }

    public function destroyCoupon(Coupon $coupon)
    {
        $coupon->delete();

        return back()->with('success', __('admin.coupon_deleted'));
    }

    /* ---------------- Helpers ---------------- */

    protected function planRules(Request $request, ?Plan $plan = null): array
    {
        return $request->validate([
            'name'              => ['required', 'string', 'max:60'],
            'slug'              => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', \Illuminate\Validation\Rule::unique('plans', 'slug')->ignore($plan?->id)],
            'headline'          => ['nullable', 'string', 'max:180'],
            'description'       => ['nullable', 'string', 'max:600'],
            'monthly_price'     => ['required', 'numeric', 'min:0'],
            'yearly_price'      => ['required', 'numeric', 'min:0'],
            'currency'          => ['required', 'string', 'size:3'],
            'trial_days'        => ['required', 'integer', 'min:0', 'max:90'],
            'seat_limit'        => ['nullable', 'integer', 'min:1'],
            'data_source_limit' => ['nullable', 'integer', 'min:1'],
            'row_limit'         => ['nullable', 'integer', 'min:1000'],
            'report_limit'      => ['nullable', 'integer', 'min:1'],
            'api_calls_limit'   => ['nullable', 'integer', 'min:100'],
            'is_popular'        => ['nullable', 'boolean'],
            'is_public'         => ['nullable', 'boolean'],
            'is_active'         => ['nullable', 'boolean'],
            'sort_order'        => ['nullable', 'integer'],
        ]);
    }

    protected function syncFeatures(Plan $plan, array $features): void
    {
        $plan->features()->delete();

        foreach (array_values(array_filter($features, fn ($f) => ! empty($f['label']))) as $i => $feature) {
            $plan->features()->create([
                'label'      => $feature['label'],
                'value'      => $feature['value'] ?? null,
                'included'   => (bool) ($feature['included'] ?? true),
                'highlight'  => (bool) ($feature['highlight'] ?? false),
                'sort_order' => $i,
            ]);
        }
    }
}
