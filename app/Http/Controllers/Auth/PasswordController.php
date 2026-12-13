<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\KeptSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public const SIGN_OUT_OTHERS = 'sign-out';

    public const STAY_SIGNED_IN = 'stay';

    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        // Flagged users have one path only: the throttled change-password flow.
        if ($request->user()->must_change_password) {
            return redirect()->route('password.change');
        }

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
            'other_devices' => ['nullable', 'in:'.self::SIGN_OUT_OTHERS.','.self::STAY_SIGNED_IN],
        ], [
            'current_password.required' => __('auth.messages.current_required_own'),
            'current_password.current_password' => __('auth.messages.current_wrong_own'),
            'password.required' => __('auth.messages.password_required'),
            'password.confirmed' => __('auth.messages.password_confirmed'),
            'password.min' => __('auth.messages.password_min', ['min' => config('ministry.password_min')]),
            'password.letters' => __('auth.messages.password_letters'),
            'password.numbers' => __('auth.messages.password_numbers'),
        ]);

        $user = $request->user();

        if (($validated['other_devices'] ?? self::SIGN_OUT_OTHERS) === self::STAY_SIGNED_IN) {
            // Keep the other devices: remember the old fingerprint (and every one still kept) before the new password clears the list.
            $kept = [...KeptSessions::for($user), Auth::guard()->hashPasswordForCookie($user->getAuthPassword())];

            $user->forceFill(['password' => Hash::make($validated['password'])])->save();

            KeptSessions::put($user, $kept);
            $request->session()->regenerate();

            return back()->with('status', 'password-updated-kept');
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Same as the forced change: sign out every other device, keep this one.
        Auth::logoutOtherDevices($validated['password']);

        $request->session()->regenerate();

        return back()->with('status', 'password-updated');
    }
}
