<?php

namespace App\Http\Controllers;

use App\Support\HomeRedirect;
use App\Support\SitePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin "View site as visitor" mode: start it (then open `/`) or end it (back to /admin). */
class SitePreviewController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        SitePreview::start($request);

        return redirect()->route('home');
    }

    public function stop(Request $request): RedirectResponse
    {
        SitePreview::stop($request);

        return redirect()->to(HomeRedirect::url($request->user()));
    }
}
