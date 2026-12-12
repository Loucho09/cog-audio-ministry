<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProblemReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'message' => is_string($this->input('message')) ? trim($this->input('message')) : $this->input('message'),
            'page' => is_string($this->input('page')) ? trim($this->input('page')) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'page' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'message.required' => 'Please tell us what went wrong.',
            'message.min' => 'Please tell us a little more about what went wrong.',
            'message.max' => 'Please keep it under 2000 characters.',
        ];
    }

    /** Only a path on this site is kept, never a full outside address. */
    public function pagePath(): ?string
    {
        $page = (string) $this->validated('page', '');
        if ($page === '') {
            return null;
        }
        $path = parse_url($page, PHP_URL_PATH);
        $host = parse_url($page, PHP_URL_HOST);
        if ($host !== null && $host !== $this->getHost()) {
            return null;
        }

        return is_string($path) && str_starts_with($path, '/') ? mb_substr($path, 0, 255) : null;
    }
}
