<?php

namespace App\Http\Controllers;

use App\Models\AppVersion;
use App\Support\AppUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * GET /api/app/version-check?platform=android&version=4: must this installed app update (force), may it (optional), or not (up_to_date)?
 * Public and without a key: it only tells the version rules, which every member may see. Asked by the Android app on opening, and by the
 * website inside either app on every page and each time the app comes back (x-app-version-check).
 */
class AppVersionCheckController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $asked = Validator::make($request->query(), [
            'platform' => ['required', 'string', 'in:'.implode(',', AppVersion::PLATFORMS)],
            'version' => ['required', 'integer', 'min:0', 'max:2100000000'],
        ]);

        if ($asked->fails()) {
            return response()->json(['message' => 'Give platform (android or ios) and version (a whole number).'], 422);
        }

        return response()->json(
            AppUpdate::check((string) $request->query('platform'), (int) $request->query('version')),
            options: JSON_UNESCAPED_SLASHES,
        );
    }
}
