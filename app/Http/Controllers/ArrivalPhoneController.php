<?php

namespace App\Http\Controllers;

use App\Services\ArrivalAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Church arrival alerts for the apps (routes/app.php). The phone's own key is the only proof, as for the duty alarm. */
class ArrivalPhoneController extends Controller
{
    public function __construct(private readonly ArrivalAlerts $alerts) {}

    public function areas(Request $request): JsonResponse
    {
        return response()->json($this->alerts->areas((string) $request->bearerToken()));
    }

    public function arrived(Request $request): JsonResponse
    {
        return response()->json($this->alerts->arrived((string) $request->bearerToken(), $request->input('church')));
    }
}
