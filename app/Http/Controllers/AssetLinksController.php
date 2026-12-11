<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use Illuminate\Http\JsonResponse;

/** /.well-known/assetlinks.json: tells Android that the app and this site belong together. */
class AssetLinksController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(AndroidApp::assetLinks() ?? abort(404), options: JSON_UNESCAPED_SLASHES);
    }
}
