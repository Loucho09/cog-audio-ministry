<?php

namespace App\Services;

use App\Models\PracticeSong;
use App\Models\PracticeSongTrack;
use App\Support\PhotoDisk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Practice songs for the mixer simulator (brain/Features/practice-songs.md). Admins upload them in Filament
 * (PracticeSongResource); every signed-in account can list and play them (PracticeSongController).
 * Files live on the photo disk under practice-songs/{song id}/, with random names.
 */
class PracticeSongs
{
    public const DIRECTORY = 'practice-songs';

    public const MAX_KB = 25 * 1024; // same 25 MB as "Your song" (resources/js/training/mixer/song.js MAX_MB)

    public const MAX_TRACKS = 16;

    /** Accepted types. audio/x-hx-aac-adts is what PHP reads from a plain .aac file. */
    public const MIMES = ['audio/mpeg', 'audio/mp3', 'audio/mp4', 'audio/x-m4a', 'audio/aac', 'audio/x-hx-aac-adts'];

    public static function directoryFor(PracticeSong $song): string
    {
        return self::DIRECTORY.'/'.$song->getKey();
    }

    /** Mixer channel key => "14 Track", in desk order. */
    public function channelOptions(): array
    {
        return collect(array_keys(config('training.simulator_channels')))
            ->mapWithKeys(fn (string $key, int $i) => [$key => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT).' '.__('training.simulator.channels.'.$key)])
            ->all();
    }

    /**
     * The row to save for one repeater item. A new upload is stored and described here; anything else in the path
     * field (an unchanged file, or a crafted string) is dropped, so a track keeps its own file or is not created.
     * Returns null for a new track without an upload.
     */
    public function trackData(PracticeSong $song, array $data, ?PracticeSongTrack $existing = null): ?array
    {
        $file = $data['path'] ?? null;
        unset($data['path'], $data['original_name'], $data['size'], $data['mime']);

        if (! $file instanceof UploadedFile) {
            return $existing ? $data : null;
        }

        $mime = $file->getMimeType();

        return $data + [
            'path' => $file->storeAs(self::directoryFor($song), Str::random(40).'.'.$this->extension($file, $mime), ['disk' => PhotoDisk::name()]),
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'size' => $file->getSize(),
            'mime' => $mime,
        ];
    }

    /** Never trust the name's extension: a file is only ever saved as .mp3, .m4a or .aac. */
    private function extension(UploadedFile $file, string $mime): string
    {
        $ext = strtolower($file->getClientOriginalExtension());

        return match (true) {
            in_array($ext, ['mp3', 'm4a', 'aac'], true) => $ext,
            in_array($mime, ['audio/mpeg', 'audio/mp3'], true) => 'mp3',
            in_array($mime, ['audio/aac', 'audio/x-hx-aac-adts'], true) => 'aac',
            default => 'm4a',
        };
    }

    /** Songs with at least one track, newest first, as the mixer reads them. */
    public function forMixer(): array
    {
        return PracticeSong::query()
            ->whereHas('tracks')
            ->with('tracks')
            ->latest()
            ->latest('id')
            ->get()
            ->map(fn (PracticeSong $song) => [
                'id' => $song->id,
                'title' => $song->title,
                'artist' => $song->artist,
                'tracks' => $song->tracks->map(fn (PracticeSongTrack $track) => [
                    'id' => $track->id,
                    'channel' => $track->channel,
                    'size' => $track->size,
                    'url' => route('training.simulator.songs.track', [$song, $track], absolute: false),
                ])->values()->all(),
            ])
            ->all();
    }
}
