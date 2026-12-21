<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\HomeRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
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
        // The login page's script (resources/js/immersive/login-confirm.js) sends this header so it can show
        // "Signed in" before moving on. Every other request (no script, other clients) gets the same redirects as before.
        $confirm = $request->header('X-Login-Confirm') === '1';

        try {
            $request->authenticate();
        } catch (ValidationException $exception) {
            if (! $confirm) {
                throw $exception;
            }

            // Same flash as a normal failed post; the page then loads the server-rendered error state.
            $back = redirect()->route('login')
                ->withInput($request->except('password'))
                ->withErrors($exception->errors(), $exception->errorBag);

            return response()->json(['redirect' => $back->getTargetUrl()], 422);
        }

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
