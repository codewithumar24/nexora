<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AccountCreatedByAdmin;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function __construct(protected ExportService $exports) {}

    public function index(Request $request)
    {
        $users = User::with('roles')
            ->search($request->query('q'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('role'), fn ($q, $r) => $q->whereHas('roles', fn ($x) => $x->where('slug', $r)))
            ->when($request->query('country'), fn ($q, $c) => $q->where('country_code', $c))
            ->when($request->query('trashed'), fn ($q) => $q->onlyTrashed())
            ->orderBy($request->query('sort', 'created_at'), $request->query('dir', 'desc'))
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users'     => $users,
            'roles'     => Role::assignable()->get(),
            'countries' => Country::orderBy('name')->get(),
            'counts'    => [
                'all'       => User::count(),
                'active'    => User::where('status', 'active')->count(),
                'pending'   => User::where('status', 'pending')->count(),
                'suspended' => User::whereIn('status', ['suspended', 'banned'])->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.users.create', [
            'roles'     => Role::assignable()->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $data = $request->safe()->except(['avatar', 'roles', 'send_invite']);
        $plainPassword = $request->input('password') ?: Str::password(14);

        $data['password'] = Hash::make($plainPassword);
        $data['password_changed_at'] = now();
        $data['email_verified_at'] = now();
        $data['trial_ends_at'] = now()->addDays(config('nexora.billing.trial_days'));

        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user = User::create($data);
        $user->syncRoles($request->input('roles'));

        if ($request->boolean('send_invite')) {
            $user->notify(new AccountCreatedByAdmin($plainPassword, $request->user()->name));
        }

        return $this->done('admin.users.index', __('admin.user_created', ['name' => $user->name]));
    }

    public function show(User $user)
    {
        return view('admin.users.show', [
            'user'          => $user->load('roles.permissions', 'directPermissions', 'organizations', 'socialAccounts'),
            'subscription'  => $user->activeSubscription()?->load('plan'),
            'invoices'      => $user->invoices()->limit(10)->get(),
            'logins'        => $user->loginHistories()->limit(15)->get(),
            'activity'      => $user->activities()->limit(20)->get(),
            'audits'        => $user->audits()->limit(20)->get(),
        ]);
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user'        => $user->load('roles', 'directPermissions'),
            'roles'       => Role::assignable()->get(),
            'permissions' => \App\Models\Permission::grouped(),
            'countries'   => Country::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        // An admin must not edit someone who outranks them.
        abort_if($user->roleLevel() > $request->user()->roleLevel() && ! $request->user()->isSuperAdmin(), 403, __('admin.outranked'));

        $data = $request->safe()->except(['avatar', 'roles', 'password']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
            $data['password_changed_at'] = now();
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->fill($data)->save();
        $user->syncRoles($request->input('roles'));

        return $this->done('admin.users.show', __('admin.user_updated'), [$user]);
    }

    /** Direct grants and denials that sit on top of the user's roles. */
    public function updatePermissions(Request $request, User $user)
    {
        $request->validate([
            'granted'   => ['array'],
            'granted.*' => ['exists:permissions,slug'],
            'denied'    => ['array'],
            'denied.*'  => ['exists:permissions,slug'],
        ]);

        $user->directPermissions()->detach();

        foreach ($request->input('granted', []) as $slug) {
            $user->grantPermission($slug);
        }

        foreach ($request->input('denied', []) as $slug) {
            $user->revokePermission($slug);
        }

        return back()->with('success', __('admin.permissions_updated'));
    }

    public function suspend(Request $request, User $user)
    {
        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        abort_if($user->id === $request->user()->id, 422, __('admin.cannot_suspend_self'));

        $user->forceFill([
            'status'            => 'suspended',
            'suspension_reason' => $request->input('reason'),
        ])->save();

        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', __('admin.user_suspended', ['name' => $user->name]));
    }

    public function restore(Request $request, string $uuid)
    {
        $user = User::withTrashed()->where('uuid', $uuid)->firstOrFail();
        $user->restore();
        $user->forceFill(['status' => 'active', 'suspension_reason' => null])->save();

        return back()->with('success', __('admin.user_restored'));
    }

    public function impersonate(Request $request, User $user)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_if($user->isAdmin(), 422, __('admin.cannot_impersonate_admin'));

        $request->session()->put('impersonator_id', $request->user()->id);
        auth()->login($user);

        return redirect()->route('account.dashboard')
            ->with('warning', __('admin.impersonating', ['name' => $user->name]));
    }

    public function stopImpersonating(Request $request)
    {
        $id = $request->session()->pull('impersonator_id');
        abort_unless($id, 403);

        auth()->loginUsingId($id);

        return redirect()->route('admin.users.index')->with('success', __('admin.impersonation_ended'));
    }

    public function forcePasswordReset(User $user)
    {
        $user->forceFill(['must_change_password' => true])->save();

        return back()->with('success', __('admin.password_reset_forced', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, __('admin.cannot_delete_self'));
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);

        $user->delete();

        return $this->done('admin.users.index', __('admin.user_deleted'));
    }

    /** Bulk actions from the table's checkbox column. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,suspend,delete,verify,export'],
            'ids'    => ['required', 'array', 'min:1'],
            'ids.*'  => ['exists:users,id'],
        ]);

        $ids = collect($data['ids'])->reject(fn ($id) => (int) $id === $request->user()->id);

        match ($data['action']) {
            'activate' => User::whereIn('id', $ids)->update(['status' => 'active', 'suspension_reason' => null]),
            'suspend'  => User::whereIn('id', $ids)->update(['status' => 'suspended', 'suspension_reason' => 'Bulk action by administrator']),
            'verify'   => User::whereIn('id', $ids)->update(['email_verified_at' => now()]),
            'delete'   => User::whereIn('id', $ids)->delete(),
            'export'   => $this->exports->queue($request->user(), 'users', 'csv', ['ids' => $ids->all()]),
        };

        return back()->with('success', __('admin.bulk_done', ['count' => $ids->count(), 'action' => $data['action']]));
    }

    public function export(Request $request)
    {
        $export = $this->exports->queue(
            $request->user(),
            'users',
            $request->query('format', 'csv'),
            $request->only(['status', 'from', 'to', 'search']),
        );

        return redirect()->route('admin.exports.index')->with('success', __('admin.export_queued'));
    }
}
