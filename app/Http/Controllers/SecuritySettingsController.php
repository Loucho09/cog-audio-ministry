<?php

namespace App\Http\Controllers;

use App\Http\Requests\Security\RecoveryEmailRequest;
use App\Services\AccountSecurity;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;

/** Security section of /settings: change the own recovery email (current password required). */
class SecuritySettingsController extends Controller
{
    public function __construct(private readonly AccountSecurity $security) {}

    public function update(RecoveryEmailRequest $request): RedirectResponse
    {
        $email = $request->validated('recovery_email');

        try {
            $this->security->requestRecoveryEmail($request->user(), $email);
        } catch (ThrottleRequestsException $e) {
            $minutes = max(1, (int) ceil(((int) ($e->getHeaders()['Retry-After'] ?? 60)) / 60));

            return redirect()->to(route('settings.edit').'#security')->withInput($request->only('recovery_email'))
                ->withErrors(['recovery_email' => __('security.recovery.throttled', ['minutes' => $minutes])]);
        }

        return redirect()->to(route('settings.edit').'#security')
            ->with('status', __('security.settings.sent', ['email' => $email]));
    }
}
