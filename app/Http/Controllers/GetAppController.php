<?php

namespace App\Http\Controllers;

use App\Support\AndroidApp;
use App\Support\IphoneApp;
use Illuminate\View\View;

/** Public "Get the COG Audio app" page (brain/Features/iphone-app.md): Android download and iPhone install, picked in the browser. */
class GetAppController extends Controller
{
    public function __invoke(): View
    {
        return view('get-app.show', [
            'androidUrl' => AndroidApp::downloadUrl(),
            'iphoneUrl' => IphoneApp::installUrl(),
        ]);
    }
}
