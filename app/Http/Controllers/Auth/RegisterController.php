<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Country;
use App\Models\Organization;
use App\Models\Plan;
use App\Services\AuthenticationService;
use App\Services\BillingService;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    public function __construct(
        protected AuthenticationService $auth,
        protected BillingService $billing,
    ) {}

    public function show(Request $request)
    {
        return view('auth.register', [
            'plans'     => Plan::public()->get(),
            'selected'  => $request->query('plan', 'growth'),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function store(RegisterRequest $request)
    {
        $user = $this->auth->register($request->validated(), $request);

        // Every account gets a workspace — it is what data and billing hang off.
        $organization = Organization::create([
            'name'          => $request->input('company') ?: $user->name."'s workspace",
            'owner_id'      => $user->id,
            'industry'      => $request->input('industry'),
            'company_size'  => $request->input('company_size'),
            'country_code'  => $user->country_code,
            'timezone'      => $user->timezone,
            'currency'      => $user->currency,
            'billing_email' => $user->email,
        ]);

        $organization->members()->attach($user->id, ['joined_at' => now()]);
        $user->forceFill(['current_organization_id' => $organization->id])->save();

        if ($plan = Plan::where('slug', $request->input('plan', 'growth'))->first()) {
            $this->billing->subscribe($user, $plan, $request->input('interval', 'monthly'));
        }

        $user->sendEmailVerificationNotification();

        $this->auth->loginVerifiedUser($request, $user, 'password');

        return redirect()->route('verification.notice')
            ->with('success', __('auth.registered', ['email' => $user->email]));
    }

    /** Step 2 of signup: connect a first data source (skippable). */
    public function connectSources(Request $request)
    {
        $request->validate(['sources' => ['array'], 'sources.*' => ['string', 'max:64']]);

        $org = $request->user()->currentOrganization;

        foreach ($request->input('sources', []) as $slug) {
            $integration = \App\Models\Integration::where('slug', $slug)->first();

            $org?->dataSources()->create([
                'integration_id' => $integration?->id,
                'created_by'     => $request->user()->id,
                'name'           => $integration?->name ?? ucfirst($slug),
                'type'           => $slug,
                'status'         => 'syncing',
            ]);
        }

        return redirect()->route('account.dashboard')->with('success', __('auth.sources_connected'));
    }
}
