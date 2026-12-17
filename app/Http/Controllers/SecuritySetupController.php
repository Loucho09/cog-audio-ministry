<?php

namespace App\Http\Controllers;

use App\Http\Requests\Security\RecoveryEmailRequest;
use App\Http\Requests\Security\SetOwnPasswordRequest;
use App\Models\User;
use App\Services\AccountSecurity;
use App\Support\HomeRedirect;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** "Secure your account" steps and the recovery email verify link (brain/Features/recovery-email.md). */
class SecuritySetupController extends Controller
{
    public function __construct(private readonly AccountSecurity $security) {}

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $step = $this->security->nextStep($user);

        if ($step === null) {
            return redirect()->to(HomeRedirect::url($user));
        }

        if ($step === AccountSecurity::STEP_PASSWORD) {
            return view('security.setup.password', ['user' => $user]);
        }

        $canSkip = ! $user->isAdminRole() && $user->recovery_email_skipped_at === null;

        if (filled($user->pending_recovery_email) && ! $request->boolean('change')) {
            return view('security.setup.inbox', [
                'user' => $user,
                'canSkip' => $canSkip,
                'waitSeconds' => $this->security->resendAvailableIn($user),
            ]);
        }

        return view('security.setup.recovery', [
            'user' => $user,
            'canSkip' => $canSkip,
            'needsPassword' => ! RecoveryEmailRequest::passwordJustSet($request),
        ]);
    }

    public function password(SetOwnPasswordRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if ($this->security->nextStep($user) !== AccountSecurity::STEP_PASSWORD) {
            return redirect()->route('security.setup');
        }

        $this->security->setPassword($user, $request->validated('password'));
        $request->session()->regenerate();
        // Right after choosing a new password the recovery step does not ask for it again.
        $request->session()->put(RecoveryEmailRequest::PASSWORD_SET_KEY, now()->timestamp);

        $request->session()->flash('status', __('security.password.saved'));

        // The racket string card (resources/js/immersive/racket-field.js) posts with fetch and plays its animation first.
        return $request->expectsJson()
            ? response()->json(['redirect' => route('security.setup')])
            : redirect()->route('security.setup');
    }

    public function recovery(RecoveryEmailRequest $request): RedirectResponse
    {
        // Outside the setup step, changes go through /settings (which asks for the current password).
        if ($this->security->nextStep($request->user()) !== AccountSecurity::STEP_RECOVERY) {
            return redirect()->route('security.setup');
        }

        try {
            $this->security->requestRecoveryEmail($request->user(), $request->validated('recovery_email'));
        } catch (ThrottleRequestsException $e) {
            return back()->withInput()->withErrors(['recovery_email' => $this->throttledMessage($e)]);
        }

        $request->session()->forget(RecoveryEmailRequest::PASSWORD_SET_KEY);

        return redirect()->route('security.setup');
    }

    /** Also used from the Security section in /settings, so it goes back to where it came from. */
    public function resend(Request $request): RedirectResponse
    {
        try {
            $this->security->resend($request->user());
        } catch (ThrottleRequestsException $e) {
            return back(fallback: route('security.setup'))->withErrors(['resend' => $this->throttledMessage($e)]);
        } catch (DomainException) {
            return back(fallback: route('security.setup'));
        }

        return back(fallback: route('security.setup'))->with('status', __('security.recovery.resent'));
    }

    public function skip(Request $request): RedirectResponse
    {
        $user = $request->user();

        // The one skip only counts while the recovery step is the step that is due.
        if ($this->security->nextStep($user) !== AccountSecurity::STEP_RECOVERY) {
            return redirect()->route('security.setup');
        }

        try {
            $this->security->skip($user);
        } catch (AuthorizationException) {
            abort(403);
        }

        return redirect()->to(HomeRedirect::url($user))->with('status', __('security.recovery.skipped'));
    }

    /** Signed link from the email (signature and expiry checked by the `signed` middleware). Works signed in or out. */
    public function verify(Request $request, User $user, string $hash): Response
    {
        $ok = $this->security->verify($user, $hash);

        $viewer = $request->user();
        $continue = $viewer ? HomeRedirect::url($viewer) : route('login');

        return response()->view('security.verified', [
            'ok' => $ok,
            // The address is shown on success only, never on the "no longer works" page.
            'email' => $ok ? $user->recovery_email : null,
            'continueUrl' => $continue,
            'signedIn' => $viewer !== null,
        ], $ok ? 200 : 410);
    }

    private function throttledMessage(ThrottleRequestsException $e): string
    {
        $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);

        return __('security.recovery.throttled', ['minutes' => max(1, (int) ceil($seconds / 60))]);
    }
}
