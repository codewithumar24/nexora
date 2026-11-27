<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BillingController extends Controller
{
    public function __construct(protected BillingService $billing) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.billing.index', [
            'subscription'   => $user->activeSubscription()?->load('plan'),
            'invoices'       => $user->invoices()->limit(12)->get(),
            'paymentMethods' => $user->paymentMethods,
            'usage'          => $this->usage($user),
        ]);
    }

    public function plans(Request $request)
    {
        return view('account.billing.plans', [
            'plans'        => Plan::public()->with('features')->get(),
            'subscription' => $request->user()->activeSubscription(),
            'interval'     => $request->query('interval', 'monthly'),
        ]);
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'plan'     => ['required', 'exists:plans,slug'],
            'interval' => ['required', 'in:monthly,yearly'],
            'seats'    => ['nullable', 'integer', 'min:1', 'max:500'],
            'coupon'   => ['nullable', 'string', 'exists:coupons,code'],
        ]);

        $plan = Plan::where('slug', $data['plan'])->firstOrFail();
        $coupon = isset($data['coupon']) ? Coupon::where('code', $data['coupon'])->first() : null;
        $current = $request->user()->activeSubscription();

        $subscription = $current
            ? $this->billing->changePlan($current, $plan, $data['interval'])
            : $this->billing->subscribe($request->user(), $plan, $data['interval'], $coupon, $data['seats'] ?? 1);

        return redirect()->route('account.billing.index')
            ->with('success', __('billing.plan_active', ['plan' => $plan->name]));
    }

    public function cancel(Request $request)
    {
        $request->validate([
            'reason'    => ['nullable', 'string', 'max:255'],
            'immediate' => ['nullable', 'boolean'],
        ]);

        $subscription = $request->user()->activeSubscription();
        abort_unless($subscription, 404);

        $this->billing->cancel($subscription, ! $request->boolean('immediate'), $request->input('reason'));

        return back()->with('success', __('billing.cancelled'));
    }

    public function resume(Request $request)
    {
        $subscription = $request->user()->subscriptions()->latest()->firstOrFail();
        $this->billing->resume($subscription);

        return back()->with('success', __('billing.resumed'));
    }

    public function invoice(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        return view('account.billing.invoice', ['invoice' => $invoice->load('items', 'transactions')]);
    }

    public function downloadInvoice(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        $html = view('account.billing.invoice-pdf', ['invoice' => $invoice->load('items')])->render();

        return response($html, 200, [
            'Content-Type'        => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$invoice->number.'.html"',
        ]);
    }

    public function storePaymentMethod(Request $request)
    {
        $data = $request->validate([
            'holder_name' => ['required', 'string', 'max:120'],
            'brand'       => ['required', 'string', 'max:24'],
            'last_four'   => ['required', 'digits:4'],
            'exp_month'   => ['required', 'integer', 'between:1,12'],
            'exp_year'    => ['required', 'integer', 'min:'.now()->year, 'max:'.(now()->year + 20)],
            'is_default'  => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_default')) {
            $request->user()->paymentMethods()->update(['is_default' => false]);
        }

        $request->user()->paymentMethods()->create($data + ['is_default' => $request->boolean('is_default')]);

        return back()->with('success', __('billing.card_added'));
    }

    public function destroyPaymentMethod(Request $request, int $method)
    {
        $request->user()->paymentMethods()->whereKey($method)->delete();

        return back()->with('success', __('billing.card_removed'));
    }

    protected function usage($user): array
    {
        $org = $user->currentOrganization;
        $plan = $user->activeSubscription()?->plan;

        return [
            'seats'    => ['used' => $org?->members()->count() ?? 1, 'limit' => $plan?->seat_limit],
            'sources'  => ['used' => $org?->dataSources()->count() ?? 0, 'limit' => $plan?->data_source_limit],
            'reports'  => ['used' => $org?->reports()->whereMonth('created_at', now()->month)->count() ?? 0, 'limit' => $plan?->report_limit],
            'api'      => ['used' => (int) $user->apiTokens()->sum('call_count'), 'limit' => $plan?->api_calls_limit],
        ];
    }
}
