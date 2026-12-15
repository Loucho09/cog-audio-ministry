<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use App\Support\AppUpdate;
use Illuminate\Http\JsonResponse;

/**
 * GET /app/version: the newest Android app members can download. Public and without a key, so the app can ask before it opens the site.
 * version: the one a phone must have; 0 = none. Kept for older app builds; newer ones ask /api/app/version-check.
 */
class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // The version a phone must have (Admin > App versions: the minimum, or the latest when "Require the latest version" is on).
        $required = AppUpdate::check('android', 0)['minimum_version'];

        return response()->json([
            'version' => $required,
            'name' => AndroidApp::latestVersionName(),
            'download_url' => $required > 0 ? AndroidApp::downloadUrl() : null,
        ], options: JSON_UNESCAPED_SLASHES);
    }
}
