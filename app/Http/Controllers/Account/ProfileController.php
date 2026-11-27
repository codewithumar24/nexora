<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ProfileRequest;
use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.profile', [
            'user'      => $request->user(),
            'countries' => Country::orderBy('name')->get(),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(ProfileRequest $request)
    {
        $user = $request->user();
        $data = $request->safe()->except('avatar');

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        // Changing the address means proving it again.
        if ($data['email'] !== $user->email) {
            $data['email_verified_at'] = null;
            $user->fill($data)->save();
            $user->sendEmailVerificationNotification();

            return back()->with('success', __('account.email_changed'));
        }

        $user->fill($data)->save();

        return back()->with('success', __('account.profile_updated'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()->symbols()],
        ]);

        $request->user()->forceFill([
            'password'            => Hash::make($request->input('password')),
            'password_changed_at' => now(),
        ])->save();

        $request->user()->notify(new \App\Notifications\PasswordChanged($request->ip()));

        return back()->with('success', __('auth.password_updated'));
    }

    public function updateNotifications(Request $request)
    {
        $request->validate(['preferences' => ['array']]);

        $keys = ['product_updates', 'weekly_digest', 'metric_alerts', 'billing_receipts', 'security_alerts', 'marketing'];

        $request->user()->forceFill([
            'notification_preferences' => collect($keys)
                ->mapWithKeys(fn ($k) => [$k => $request->boolean("preferences.$k")])
                ->all(),
        ])->save();

        return back()->with('success', __('account.notifications_updated'));
    }

    public function destroy(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirmation'     => ['required', 'in:DELETE'],
        ]);

        $user = $request->user();
        $user->forceFill(['status' => 'archived'])->save();

        auth()->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', __('account.deleted'));
    }
}
