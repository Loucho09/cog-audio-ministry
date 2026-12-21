<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Models\User;
use App\Services\AccountSecurity;
use App\Support\ProfilePhoto;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information. The name saves at once; a new email only becomes
     * the sign-in email after its confirm link is opened (AccountSecurity::requestEmailChange).
     */
    public function update(ProfileUpdateRequest $request, AccountSecurity $security): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name']))->save();

        $email = (string) $request->validated('email');
        if (mb_strtolower($email) === mb_strtolower($user->email)) {
            return Redirect::route('profile.edit')->with('status', 'profile-updated');
        }

        try {
            $security->requestEmailChange($user, $email);
        } catch (ThrottleRequestsException $e) {
            $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

            return Redirect::route('profile.edit')->withInput()->withErrors([
                'email' => __('security.email_change.throttled', ['minutes' => max(1, (int) ceil($seconds / 60))]),
            ]);
        }

        return Redirect::route('profile.edit')->with('status', 'email-change-sent');
    }

    /** Signed link from the new address. Only the account it was made for may use it. */
    public function confirmEmail(Request $request, AccountSecurity $security, User $user, string $hash): Response
    {
        abort_unless($request->user()->is($user), 403);

        $ok = $security->confirmEmailChange($user, $hash);

        return response()->view('security.email-confirmed', [
            'ok' => $ok,
            'email' => $ok ? $user->email : null,
        ], $ok ? 200 : 410);
    }

    public function cancelEmailChange(Request $request, AccountSecurity $security): RedirectResponse
    {
        $security->cancelEmailChange($request->user());

        return Redirect::route('profile.edit')->with('status', 'email-change-cancelled');
    }

    /**
     * Turn duty emails on or off. In-app notifications are always kept.
     */
    public function updateNotifications(UpdateNotificationPreferencesRequest $request): RedirectResponse
    {
        // forceFill: the column is deliberately not mass-assignable.
        $request->user()->forceFill([
            'email_notifications' => $request->boolean('email_notifications'),
        ])->save();

        return Redirect::route('profile.edit')->with('status', 'notifications-updated');
    }

    /** Own profile photo: jpg, png or webp, cut to a small square. */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('photo', [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [], ['photo' => __('terms.profile_page.photo')]);

        if (! ProfilePhoto::replace($request->user(), $request->file('photo'))) {
            return Redirect::to(route('profile.edit').'#photo')
                ->withErrors(['photo' => __('terms.profile_page.photo_unreadable')], 'photo');
        }

        return Redirect::to(route('profile.edit').'#photo')->with('status', 'photo-updated');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        ProfilePhoto::remove($request->user());

        return Redirect::to(route('profile.edit').'#photo')->with('status', 'photo-removed');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Only plain members (or role-less accounts) may delete themselves.
        abort_unless($user->canSelfDelete(), 403);

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        // Duty history is kept (restrict foreign key), so the account stays.
        if ($user->dutyAssignments()->exists()) {
            return back()->withErrors([
                'password' => "You have duty history, so your account can't be deleted here. Please contact your branch leader.",
            ], 'userDeletion');
        }

        // Log out first: logout() saves the user, which would re-insert a deleted model.
        Auth::logout();

        // Model delete (not a query) so Spatie detaches the role rows.
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
