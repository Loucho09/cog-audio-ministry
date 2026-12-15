<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountSettingsRequest;
use App\Http\Requests\UpdateFacebookRequest;
use App\Http\Requests\UpdatePhoneRequest;
use App\Services\AccountSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The signed-in user's own settings page. There is no user id in the route: nobody can edit someone else. */
class SettingsController extends Controller
{
    public function __construct(private AccountSettings $settings) {}

    public function edit(Request $request): View
    {
        return view('settings.edit', [
            'user' => $request->user(),
            'settings' => $this->settings->for($request->user()),
        ]);
    }

    public function update(UpdateAccountSettingsRequest $request): RedirectResponse|JsonResponse
    {
        $saved = $this->settings->update($request->user(), $request->settings());

        // The navbar theme toggle saves in the background.
        if ($request->expectsJson()) {
            return response()->json(['theme' => $saved['theme']]);
        }

        return redirect()->route('settings.edit')->with('status', 'settings-saved');
    }

    /** Own contact number (brain/Features/member-phone.md). Empty clears it. */
    public function updatePhone(UpdatePhoneRequest $request): RedirectResponse
    {
        $phone = $request->normalizedPhone();
        $request->user()->update(['phone' => $phone]);

        return redirect()->to(route('profile.edit').'#contact')
            ->with('phone_status', $phone === null ? 'cleared' : 'saved');
    }

    /** Own Facebook profile link (brain/Features/facebook-profile-link.md). Empty clears it. */
    public function updateFacebook(UpdateFacebookRequest $request): RedirectResponse
    {
        $url = $request->normalizedUrl();
        $request->user()->update(['facebook_url' => $url]);

        return redirect()->to(route('profile.edit').'#facebook')
            ->with('facebook_status', $url === null ? 'cleared' : 'saved');
    }

    /** Church arrival alerts on or off (brain/Features/arrival-alerts.md). Off also stops the app's welcomes at once. */
    public function updateArrivalAlerts(Request $request): RedirectResponse
    {
        $on = $request->boolean('on');
        $request->user()->forceFill(['arrival_alerts' => $on])->save();

        return redirect()->to(route('settings.edit').'#arrival')->with('arrival_status', $on ? 'on' : 'off');
    }
}
