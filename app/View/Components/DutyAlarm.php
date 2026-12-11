<?php

namespace App\View\Components;

use App\Support\AlarmBrowser;
use App\Support\AndroidApp;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The "Duty alarm" card in settings: this phone is connected, or how to get the app. Nothing while there is no app to download and this
 * browser is not connected, and no install steps for people who cannot have duties.
 */
class DutyAlarm extends Component
{
    public bool $connected = false;

    public ?string $downloadUrl = null;

    public function __construct(AlarmBrowser $browser)
    {
        if (($user = auth()->user()) === null) {
            return;
        }

        $this->connected = $browser->isConnectedFor($user);
        $this->downloadUrl = $this->connected || ($user->hasRole('member') && ! $user->isAdminRole()) ? AndroidApp::downloadUrl() : null;
    }

    public function shouldRender(): bool
    {
        return $this->connected || $this->downloadUrl !== null;
    }

    public function render(): View
    {
        return view('components.duty-alarm', [
            'openUrl' => AndroidApp::alarmUrl(route('settings.edit', ['app' => 'missing']).'#duty-alarm'),
            // The browser came back because it found no app to open.
            'missing' => request()->query('app') === 'missing',
        ]);
    }
}
