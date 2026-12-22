<?php

namespace App\Services;

use App\Models\PracticeSong;
use App\Models\PracticeSongTrack;
use App\Support\PhotoDisk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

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

    /** Marks a file that came from "Add all parts at once" in the form state, so its row can show the name. */
    public const PART_KEY = 'part-';

    /** What the free song splitter calls its six files, and the channel each one plays on. */
    private const SPLITTER_NAMES = ['vocals' => 'vox1', 'guitar' => 'elgtr', 'bass' => 'bass', 'piano' => 'keys', 'drums' => 'oh', 'other' => 'track'];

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
     * Files picked together, as new rows for the song form, in name order. The channel is read from each name and never given twice:
     * a name that says nothing, or a channel already in $taken, leaves it empty for the admin to choose.
     *
     * @param  array<UploadedFile>  $files
     * @param  array<string>  $taken
     */
    public function rowsFromFiles(array $files, array $taken = []): array
    {
        $rows = [];
        usort($files, fn (UploadedFile $a, UploadedFile $b) => strnatcasecmp($a->getClientOriginalName(), $b->getClientOriginalName())); // uploads finish in any order

        foreach ($files as $file) {
            $channel = $this->channelFromName($file->getClientOriginalName());
            $channel = in_array($channel, $taken, true) ? null : $channel;
            $taken[] = $channel;
            $rows[(string) Str::uuid()] = ['path' => [self::PART_KEY.Str::uuid() => $file], 'channel' => $channel];
        }

        return $rows;
    }

    /**
     * The song's title for files picked together: what follows " - " when every name ends the same ("07 El Gtr - yahweh-oh.mp3"),
     * else the folder's name. "yahweh-oh" becomes "Yahweh Oh"; a name already written with spaces or capitals stays as it is.
     *
     * @param  array<string>  $names
     */
    public function titleFromNames(array $names, string $folder): string
    {
        $endings = array_unique(array_map(fn (string $name) => Str::after(pathinfo($name, PATHINFO_FILENAME), ' - '), $names));
        $title = trim(count($endings) === 1 ? reset($endings) : $folder);

        return Str::limit(preg_match('/[\sA-Z]/', $title) ? $title : Str::headline($title), 120, '');
    }

    /**
     * Files whose name gives no channel, or one that another file already has.
     *
     * @param  array<string>  $names
     * @return array<string>
     */
    public function namesWithoutChannel(array $names): array
    {
        $taken = [];

        return array_values(array_filter($names, function (string $name) use (&$taken): bool {
            $channel = $this->channelFromName($name);
            $unclear = $channel === null || in_array($channel, $taken, true);
            $taken[] = $channel;

            return $unclear;
        }));
    }

    /** Stores one part of a picked folder on the channel its name says. Sending the same part again replaces it. Null when the name says no channel. */
    public function storePart(PracticeSong $song, UploadedFile $file): ?PracticeSongTrack
    {
        $channel = $this->channelFromName($file->getClientOriginalName());

        if ($channel === null) {
            return null;
        }

        $sort = array_search($channel, array_keys($this->channelOptions()), true) + 1; // desk order: parts arrive in any order

        return $song->tracks()->updateOrCreate(['channel' => $channel], $this->trackData($song, ['path' => $file, 'sort' => $sort]));
    }

    /** "07 El Gtr - Song.mp3" (number and name as in the channel list) or a song splitter's own name, such as "guitar.mp3". */
    private function channelFromName(string $name): ?string
    {
        $name = Str::slug(pathinfo($name, PATHINFO_FILENAME));

        foreach ($this->channelOptions() as $key => $label) {
            if (str_starts_with($name.'-', Str::slug($label).'-')) {
                return $key;
            }
        }

        return self::SPLITTER_NAMES[$name] ?? null;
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

        // The disks answer false instead of throwing. Without this a failed write would leave a silent channel.
        $path = $file->storeAs(self::directoryFor($song), Str::random(40).'.'.$this->extension($file, $mime), ['disk' => PhotoDisk::name()]);
        throw_unless($path, RuntimeException::class, 'The practice song file could not be stored on the photo disk.');

        return $data + [
            'path' => $path,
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
