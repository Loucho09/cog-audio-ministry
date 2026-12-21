<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\HomeRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        // The login card's script (resources/js/immersive/racket-field.js) sends X-Login-Confirm with Accept: application/json:
        // a wrong password or a lockout then comes back as Laravel's normal 422 JSON (message + errors, nothing flashed),
        // and a success as {redirect}. Every other request (no script, other clients) gets the same redirects as before.
        $confirm = $request->header('X-Login-Confirm') === '1';

        $request->authenticate();

        $request->session()->regenerate();

        $redirect = HomeRedirect::intended($request->user());

        return $confirm ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
