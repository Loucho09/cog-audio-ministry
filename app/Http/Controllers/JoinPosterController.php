<?php

namespace App\Http\Controllers;

use App\Support\QrLabel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Printable "Join the audio ministry" poster for the lobby or bulletin: one QR code to /join, admins only. */
class JoinPosterController extends Controller
{
    public function __invoke(Request $request, QrLabel $qr): View
    {
        abort_unless($request->user()->isAdminRole(), 403);

        $url = route('join.create');

        return view('join.poster', [
            'url' => $url,
            'svg' => $qr->svgForUrl($url),
        ]);
    }
}
