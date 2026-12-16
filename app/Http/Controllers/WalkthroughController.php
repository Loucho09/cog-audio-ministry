<?php

namespace App\Http\Controllers;

use App\Support\Walkthrough;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The member finished or skipped a tour (resources/js/walkthrough.js), so it no longer starts by itself. */
class WalkthroughController extends Controller
{
    public function __invoke(Request $request, string $tour): JsonResponse
    {
        abort_unless(Walkthrough::isTour($tour), 404);
        Walkthrough::markDone($request->user(), $tour);

        return response()->json(['done' => true]);
    }
}
