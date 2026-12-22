<?php

namespace App\Filament\Resources\PracticeSongs\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use App\Services\PracticeSongs;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;

class CreatePracticeSong extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = PracticeSongResource::class;

    /** Files of the picked song folder while they upload (filament/practice-song-folder.blade.php). The form's own rules check them on save. */
    public array $folder = [];

    /** The title the last folder gave. */
    #[Locked]
    public ?string $folderTitle = null;

    /**
     * Every file of the folder is here: fill the title and one row per file, then save the song. When a name does not say its
     * channel, nothing is saved: the returned message asks the admin to choose that channel in the form.
     */
    public function addFolder(string $name): ?string
    {
        $files = array_values(array_filter($this->folder, fn ($file) => $file instanceof UploadedFile));
        $this->folder = [];

        if ($files === []) {
            return null;
        }

        // Said here because the upload box, and so its own error, is hidden on rows that show a file name.
        $bad = array_filter($files, fn (UploadedFile $file) => ! in_array($file->getMimeType(), PracticeSongs::MIMES, true));

        if ($bad !== []) {
            return __('practice_songs.folder_bad', ['names' => implode(', ', array_map(fn (UploadedFile $file) => $file->getClientOriginalName(), $bad))]);
        }

        // The folder is the whole song: choosing another one replaces the rows, and the title unless the admin typed it.
        $songs = app(PracticeSongs::class);
        $rows = $songs->rowsFromFiles($files);
        $this->form->getFlatFields()['tracks']->state($rows);

        if (in_array($this->data['title'] ?? null, [null, '', $this->folderTitle], true)) {
            $this->data['title'] = $this->folderTitle = $songs->titleFromFiles($files, $name);
        }

        $unclear = array_filter($rows, fn (array $row) => blank($row['channel'] ?? null));

        if ($unclear !== []) {
            $names = array_map(fn (array $row) => collect($row['path'])->first()->getClientOriginalName(), $unclear);

            return __('practice_songs.folder_check', ['names' => implode(', ', $names)]);
        }

        $this->create();

        return null;
    }

    /** Always the signed-in admin and their branch, never form input. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'uploaded_by' => auth()->id(), 'branch_id' => auth()->user()->branch_id];
    }
}
