<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Services\AccountSecurity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Old "change temporary password" address. Temporary passwords are now replaced on the
 * "Secure your account" page (SecuritySetupController); links to this route land there.
 */
class ChangePasswordController extends Controller
{
    public function create(Request $request): RedirectResponse
    {
        return $request->user()->must_change_password
            ? redirect()->route('security.setup')
            : redirect()->route('profile.edit');
    }

    /** Reached only by accounts without a temporary password (the middleware sends flagged ones to the setup page). */
    public function store(ChangePasswordRequest $request, AccountSecurity $security): RedirectResponse
    {
        $security->setPassword($request->user(), $request->validated('password'));

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Your password has been changed.');
    }
}
