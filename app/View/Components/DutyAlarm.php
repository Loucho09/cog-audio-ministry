<?php

namespace App\View\Components;

use App\Support\AlarmBrowser;
use App\Support\AndroidApp;
use App\Support\IphoneApp;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The "Duty alarm" card in settings: this phone is connected, or how to get the app. Nothing while there is no app to download and this
 * browser is not connected, and no install steps for people who cannot have duties.
 * Inside the iPhone app the card is always there and opens the app's alarm screen; in iPhone Safari members get the iPhone install steps.
 */
class DutyAlarm extends Component
{
    public bool $connected = false;

    public ?string $downloadUrl = null;

    /** This page is open inside the iPhone app. */
    public bool $inIphoneApp = false;

    /** iPhone install link for members in a browser, or null. */
    public ?string $iphoneInstallUrl = null;

    public function __construct(AlarmBrowser $browser, Request $request)
    {
        if (($user = auth()->user()) === null) {
            return;
        }

        $this->connected = $browser->isConnectedFor($user);
        $this->inIphoneApp = IphoneApp::isApp($request);
        $mayInstall = $user->hasRole('member') && ! $user->isAdminRole();

        if ($this->inIphoneApp) {
            // Only "download the newest app" here, and only for whoever already uses the alarm or may install it.
            $this->downloadUrl = $this->connected || $mayInstall ? IphoneApp::installUrl() : null;

            return;
        }

        $this->downloadUrl = $this->connected || $mayInstall ? AndroidApp::downloadUrl() : null;
        $this->iphoneInstallUrl = $mayInstall ? IphoneApp::installUrl() : null;
    }

    public function shouldRender(): bool
    {
        return $this->inIphoneApp || $this->connected || $this->downloadUrl !== null || $this->iphoneInstallUrl !== null;
    }

    public function render(): View
    {
        return view('components.duty-alarm', [
            'openUrl' => $this->inIphoneApp ? IphoneApp::alarmUrl() : AndroidApp::alarmUrl(route('settings.edit', ['app' => 'missing']).'#duty-alarm'),
            // The browser came back because it found no app to open (Android only).
            'missing' => ! $this->inIphoneApp && request()->query('app') === 'missing',
            // The Android card: a connected phone, or install steps when there is an APK.
            'android' => ! $this->inIphoneApp && ($this->connected || $this->downloadUrl !== null),
        ]);
    }
}
