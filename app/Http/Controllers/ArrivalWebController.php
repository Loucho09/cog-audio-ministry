<?php

namespace App\Http\Controllers;

use App\Services\ArrivalAlerts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Church arrival welcome on the website (components/arrival-check): the signed-in member's phone found itself inside a church's area. */
class ArrivalWebController extends Controller
{
    public function __invoke(Request $request, ArrivalAlerts $alerts): JsonResponse
    {
        return response()->json($alerts->arrivedFor($request->user(), $request->input('church')))->header('Cache-Control', 'no-store');
    }
}
