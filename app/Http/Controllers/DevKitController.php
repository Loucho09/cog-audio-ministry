<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DevKitController extends Controller
{
    /** Local-only preview of the simple UX kit. */
    public function __invoke(): View
    {
        abort_unless(app()->isLocal(), 404);

        return view('dev.kit');
    }
}
