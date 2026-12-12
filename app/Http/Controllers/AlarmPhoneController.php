<?php

namespace App\Http\Controllers;

use App\Services\DutyAlarm;
use App\Support\AndroidApp;
use App\Support\IphoneApp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What the Android and iPhone apps call (routes/app.php). No session: the phone's own key is the only proof. */
class AlarmPhoneController extends Controller
{
    public function __construct(private readonly DutyAlarm $alarm) {}

    public function pair(Request $request): JsonResponse
    {
        // Anything that is not text counts as a wrong code, with the same answer.
        $text = fn (string $name) => is_string($value = $request->input($name)) ? $value : '';

        return response()->json(['key' => $this->alarm->pair($text('code'), $text('verifier'))]);
    }

    public function duties(Request $request): JsonResponse
    {
        // latest_version (Android versionCode) and latest_ios_version: newest app, so the app can say there is a newer one. 0 = unknown.
        return response()->json([
            ...$this->alarm->duties((string) $request->bearerToken()),
            'latest_version' => AndroidApp::latestVersion(),
            'latest_ios_version' => IphoneApp::latestVersion(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->alarm->turnOff((string) $request->bearerToken());

        return response()->json(['connected' => false]);
    }
}
