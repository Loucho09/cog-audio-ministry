<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

/**
 * Android "Share to COG Audio" (brain/Features/mixer-song-sources.md). The phone's service worker (public/sw.js) normally answers this
 * address itself and keeps the song on the phone. This only runs when it is not ready yet (the mixer was never opened on this phone):
 * the song is never read, kept or checked here, and the member is sent to the mixer, which asks to share it again.
 * Public and without session or CSRF (routes/app.php): it does nothing, and the mixer page itself needs a signed-in member.
 */
class SharedSongController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return self::backToMixer();
    }

    /** 303, so the phone opens the mixer with GET. Also the answer to a song bigger than the server takes (bootstrap/app.php). */
    public static function backToMixer(): RedirectResponse
    {
        return redirect()->route('training.simulator', ['shared' => 'again'], 303);
    }
}
