<?php

namespace App\Http\Requests;

use App\Models\ThankYouNote;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreThankYouNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recipient = $this->recipient();

        return $recipient !== null && ($this->user()?->can('create', [ThankYouNote::class, $recipient]) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'to' => ['required', 'integer'],
            'event' => ['nullable', 'integer'],
            'body' => ['required', 'string', 'max:'.ThankYouNote::MAX_LENGTH],
        ];
    }

    public function recipient(): ?User
    {
        return User::find($this->integer('to'));
    }
}
