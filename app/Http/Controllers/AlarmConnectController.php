<?php

namespace App\Http\Controllers;

use App\Services\DutyAlarm;
use App\Support\AlarmBrowser;
use App\Support\AndroidApp;
use App\Support\IphoneApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** "Connect this phone?": opened by the Android or iPhone app, answered by the signed-in member. */
class AlarmConnectController extends Controller
{
    public function __construct(private readonly DutyAlarm $alarm, private readonly AlarmBrowser $browser) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $challenge = $request->query('challenge');

        return $this->emailFirst($request) ?? response()->view('alarm.connect', [
            'challenge' => $this->alarm->isChallenge($challenge) ? $challenge : null,
        ]);
    }

    public function store(Request $request): Response|RedirectResponse
    {
        if ($redirect = $this->emailFirst($request)) {
            return $redirect;
        }

        $challenge = $request->input('challenge');

        if (! $this->alarm->isChallenge($challenge)) {
            return response()->view('alarm.connect', ['challenge' => null], 422);
        }

        $code = $this->alarm->startPairing($request->user(), $challenge, $this->browser->remember());

        // Shown right here and never in an address of the site, so the code is not in the history or an access log.
        // The iPhone app's web view says so in its user agent; anything else gets the Android link, as before.
        $appUrl = IphoneApp::isApp($request) ? IphoneApp::connectUrl($code) : AndroidApp::connectUrl($code);

        return response()->view('alarm.open', ['appUrl' => $appUrl]);
    }

    /** The `verified` middleware lets everyone through while User is not a MustVerifyEmail, so this rule is here. */
    private function emailFirst(Request $request): ?RedirectResponse
    {
        return $request->user()->hasVerifiedEmail() ? null : redirect()->route('verification.notice');
    }
}
