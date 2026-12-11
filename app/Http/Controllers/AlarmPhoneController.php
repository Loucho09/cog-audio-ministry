<?php

namespace App\Http\Controllers;

use App\Services\DutyAlarm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** What the Android app calls (routes/app.php). No session: the phone's own key is the only proof. */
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
        return response()->json($this->alarm->duties((string) $request->bearerToken()));
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->alarm->turnOff((string) $request->bearerToken());

        return response()->json(['connected' => false]);
    }
}
