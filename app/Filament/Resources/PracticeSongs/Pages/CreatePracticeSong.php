<?php

namespace App\Filament\Resources\PracticeSongs\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use App\Models\PracticeSong;
use App\Services\PracticeSongs;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Besides the form: "Choose song folder" (filament/practice-song-folder.blade.php) calls startFolder, sends each file to
 * PracticeSongController::storePart, then calls finishFolder, or cancelFolder when a file could not be sent.
 */
class CreatePracticeSong extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = PracticeSongResource::class;

    /** The song a folder is being sent to. */
    #[Locked]
    public ?int $folderSongId = null;

    /**
     * Checks the file names before anything is sent, then makes the song.
     *
     * @return array{problem: string}|array{url: string}
     */
    public function startFolder(string $folder, array $names): array
    {
        $this->authorizeAccess();
        $this->cancelFolder(); // an earlier try whose own cancel did not arrive

        $songs = app(PracticeSongs::class);
        $names = array_values(array_filter($names, is_string(...)));
        $unclear = $songs->namesWithoutChannel($names);

        if ($names === [] || $unclear !== []) {
            return ['problem' => $names === [] ? __('practice_songs.folder_none') : __('practice_songs.folder_check', ['names' => implode(', ', $unclear)])];
        }

        $typed = fn (string $key): string => Str::limit(trim((string) (is_string($value = $this->data[$key] ?? null) ? $value : '')), 120, '');

        $title = $typed('title') ?: $songs->titleFromNames($names, $folder);

        if ($title === '') { // files picked without a folder, with names such as "vocals.mp3"
            return ['problem' => __('practice_songs.folder_title')];
        }

        $song = PracticeSong::create($this->mutateFormDataBeforeCreate([
            'title' => $title,
            'artist' => $typed('artist') ?: null,
        ]));
        $this->folderSongId = $song->id;

        return ['url' => route('practice-songs.parts.store', $song, absolute: false)];
    }

    /** Every part is stored: back to the list. */
    public function finishFolder(): void
    {
        $this->record = PracticeSong::findOrFail($this->folderSongId);
        $this->getCreatedNotification()?->send();
        $this->redirect($this->getRedirectUrl());
    }

    /** A part could not be sent: a song with missing parts must not stay in the mixer. */
    public function cancelFolder(): void
    {
        PracticeSong::find($this->folderSongId)?->delete();
        $this->folderSongId = null;
    }

    /** Always the signed-in admin and their branch, never form input. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'uploaded_by' => auth()->id(), 'branch_id' => auth()->user()->branch_id];
    }
}
