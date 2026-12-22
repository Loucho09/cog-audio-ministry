<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePracticeSongPartRequest;
use App\Models\PracticeSong;
use App\Models\PracticeSongTrack;
use App\Services\PracticeSongs;
use App\Support\PhotoDisk;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Church songs in the mixer simulator (brain/Features/practice-songs.md). Any signed-in account may play them. */
class PracticeSongController extends Controller
{
    public function index(PracticeSongs $songs): JsonResponse
    {
        return response()->json($songs->forMixer());
    }

    /** One file of a song folder ("Choose song folder" in /admin). Stored for good in this request: Laravel Cloud's own disk does not last until the next one. */
    public function storePart(StorePracticeSongPartRequest $request, PracticeSong $song, PracticeSongs $songs): JsonResponse
    {
        abort_if($songs->storePart($song, $request->file('file')) === null, 422);

        return response()->json(['ok' => true]);
    }

    /** One track's file. The route's scoped binding gives a 404 for a track of another song. */
    public function track(PracticeSong $song, PracticeSongTrack $track): StreamedResponse
    {
        $disk = PhotoDisk::get();
        abort_unless($disk->exists($track->path), 404);

        return $disk->response($track->path, null, [
            'Content-Type' => $track->mime,
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
