<?php

namespace App\Http\Controllers;

use App\Services\PhonePush;
use App\Support\ThisPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** "This phone" on the dashboard and in settings (resources/js/phone-push.js). Always the signed-in user's own phones. */
class PhonePushController extends Controller
{
    public function __construct(private PhonePush $push, private ThisPhone $phone) {}

    public function store(Request $request): JsonResponse
    {
        $this->push->turnOn($request->user(), $request->only(['endpoint', 'keys', 'encoding']));
        $this->phone->remember($request->string('endpoint')->toString());

        return response()->json(['on' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->push->turnOff($request->user(), $this->endpoint($request));
        $this->phone->turnOff();

        return response()->json(['on' => false]);
    }

    public function test(Request $request): JsonResponse
    {
        $sent = $this->push->test($request->user(), $this->endpoint($request));

        return response()->json(['sent' => $sent, 'on' => $sent || $this->phone->fingerprint($request->user()) !== null]);
    }

    private function endpoint(Request $request): string
    {
        return $request->validate(['endpoint' => ['required', 'string', 'max:1024']])['endpoint'];
    }
}
