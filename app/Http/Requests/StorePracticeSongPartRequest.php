<?php

namespace App\Http\Requests;

use App\Services\PracticeSongs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StorePracticeSongPartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('song'));
    }

    /** Over the server's own upload limit is not a damaged file: say so, so the admin knows what to fix. */
    protected function prepareForValidation(): void
    {
        $file = $this->file('file');
        abort_if($file instanceof UploadedFile && $file->getError() === UPLOAD_ERR_INI_SIZE, 413);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:'.PracticeSongs::MAX_KB, 'mimetypes:'.implode(',', PracticeSongs::MIMES)]];
    }
}
