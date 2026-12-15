<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use Illuminate\Http\JsonResponse;

/**
 * GET /app/version: the newest Android app members can download. Public and without a key, so the app can ask before it opens the site.
 * version 0 = nothing to download (or unknown): then no app asks for an update. Lowering ANDROID_VERSION takes the update screen away again.
 */
class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'version' => AndroidApp::latestVersion(),
            'name' => AndroidApp::latestVersionName(),
            'download_url' => AndroidApp::latestVersion() > 0 ? AndroidApp::downloadUrl() : null,
        ], options: JSON_UNESCAPED_SLASHES);
    }
}
