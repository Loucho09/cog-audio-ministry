<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use App\Support\IphoneApp;
use Illuminate\View\View;

/**
 * Settings > The COG Audio app: where a signed-in member gets or updates the app. Reads the same config as the app's own
 * "newer version" check (AlarmPhoneController), so a new ANDROID_DOWNLOAD_URL and ANDROID_VERSION show here at once.
 */
class SettingsAppController extends Controller
{
    public function __invoke(): View
    {
        return view('settings.app', [
            'androidUrl' => AndroidApp::downloadUrl(),
            'androidVersion' => AndroidApp::latestVersionName(),
            'iphoneUrl' => IphoneApp::installUrl(),
        ]);
    }
}
