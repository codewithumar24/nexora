<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Integration;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\Role;
use App\Notifications\TeamInvitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WorkspaceController extends Controller
{
    /** Shown when someone lands in the account area without a workspace. */
    public function create(Request $request)
    {
        if ($request->user()->currentOrganization) {
            return redirect()->route('account.workspace.edit');
        }

        return view('account.workspace.create', [
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'industry'     => ['nullable', 'string', 'max:80'],
            'company_size' => ['nullable', 'string', 'max:32'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'timezone'     => ['required', 'timezone'],
            'currency'     => ['required', 'string', 'size:3'],
        ]);

        $organization = Organization::create($data + [
            'owner_id'      => $request->user()->id,
            'billing_email' => $request->user()->email,
        ]);

        $organization->members()->attach($request->user()->id, ['joined_at' => now()]);
        $request->user()->forceFill(['current_organization_id' => $organization->id])->save();

        return redirect()->route('account.workspace.sources')
            ->with('success', __('workspace.created', ['name' => $organization->name]));
    }

    public function edit(Request $request)
    {
        $org = $request->user()->currentOrganization;

        return view('account.workspace.edit', [
            'organization' => $org,
            'members'      => $org->members()->with('roles')->get(),
            'invitations'  => Invitation::where('organization_id', $org->id)->whereNull('accepted_at')->get(),
            'roles'        => Role::assignable()->where('level', '<', 90)->get(),
            'countries'    => Country::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $org = $request->user()->currentOrganization;
        abort_unless($org->owner_id === $request->user()->id || $request->user()->can('workspace.update'), 403);

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'website'       => ['nullable', 'url', 'max:180'],
            'industry'      => ['nullable', 'string', 'max:80'],
            'company_size'  => ['nullable', 'string', 'max:32'],
            'country_code'  => ['nullable', 'string', 'size:2'],
            'timezone'      => ['required', 'timezone'],
            'currency'      => ['required', 'string', 'size:3'],
            'vat_number'    => ['nullable', 'string', 'max:64'],
            'billing_email' => ['nullable', 'email', 'max:180'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'logo'          => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($org->logo_path) {
                Storage::disk('public')->delete($org->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $org->fill($data)->save();

        return back()->with('success', __('account.workspace_updated'));
    }

    public function invite(Request $request)
    {
        $data = $request->validate([
            'email'   => ['required', 'email', 'max:180'],
            'role_id' => ['required', 'exists:roles,id'],
            'message' => ['nullable', 'string', 'max:500'],
        ]);

        $org = $request->user()->currentOrganization;
        $plan = $request->user()->activeSubscription()?->plan;

        if ($plan?->seat_limit && $org->members()->count() >= $plan->seat_limit) {
            return back()->withErrors(['email' => __('billing.seat_limit_reached', ['limit' => $plan->seat_limit])]);
        }

        $plain = Str::random(48);

        $invitation = Invitation::create([
            'organization_id' => $org->id,
            'invited_by'      => $request->user()->id,
            'email'           => strtolower($data['email']),
            'role_id'         => $data['role_id'],
            'token_hash'      => hash('sha256', $plain),
            'message'         => $data['message'] ?? null,
            'expires_at'      => now()->addDays(14),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new TeamInvitation($invitation, $plain, $org, $request->user()));

        return back()->with('success', __('account.invitation_sent', ['email' => $invitation->email]));
    }

    public function revokeInvite(Request $request, Invitation $invitation)
    {
        abort_unless($invitation->organization_id === $request->user()->current_organization_id, 403);

        $invitation->forceFill(['revoked_at' => now()])->save();

        return back()->with('success', __('account.invitation_revoked'));
    }

    public function removeMember(Request $request, int $member)
    {
        $org = $request->user()->currentOrganization;
        abort_unless($org->owner_id === $request->user()->id, 403);
        abort_if($member === $org->owner_id, 422, __('account.cannot_remove_owner'));

        $org->members()->detach($member);

        return back()->with('success', __('account.member_removed'));
    }

    public function switchTo(Request $request, Organization $organization)
    {
        abort_unless($organization->members()->whereKey($request->user()->id)->exists(), 403);

        $request->user()->forceFill(['current_organization_id' => $organization->id])->save();

        return redirect()->route('account.dashboard')->with('success', __('account.workspace_switched', ['name' => $organization->name]));
    }

    /* ---------------- Data sources ---------------- */

    public function sources(Request $request)
    {
        $org = $request->user()->currentOrganization;

        return view('account.workspace.sources', [
            'sources'      => $org->dataSources()->with('integration')->latest()->get(),
            'integrations' => Integration::where('is_active', true)->orderBy('category')->get()->groupBy('category'),
        ]);
    }

    public function connectSource(Request $request)
    {
        $data = $request->validate([
            'integration_id' => ['required', 'exists:integrations,id'],
            'name'           => ['required', 'string', 'max:120'],
            'sync_frequency' => ['required', 'in:realtime,hourly,daily,weekly'],
        ]);

        $integration = Integration::findOrFail($data['integration_id']);

        $request->user()->currentOrganization->dataSources()->create([
            'integration_id' => $integration->id,
            'created_by'     => $request->user()->id,
            'name'           => $data['name'],
            'type'           => $integration->slug,
            'sync_frequency' => $data['sync_frequency'],
            'status'         => 'syncing',
        ]);

        return back()->with('success', __('account.source_connected', ['name' => $integration->name]));
    }

    public function disconnectSource(Request $request, \App\Models\DataSource $source)
    {
        abort_unless($source->organization_id === $request->user()->current_organization_id, 403);

        $source->delete();

        return back()->with('success', __('account.source_disconnected'));
    }
}
