<?php

namespace App\Http\Requests;

use App\Rules\FacebookProfileUrl;
use App\Support\FacebookUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Own Facebook profile link on /settings (brain/Features/facebook-profile-link.md). Errors use the "facebook" bag. */
class UpdateFacebookRequest extends FormRequest
{
    protected $errorBag = 'facebook';

    protected function getRedirectUrl(): string
    {
        return route('settings.edit').'#facebook';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Empty clears the link.
        return ['facebook_url' => ['bail', 'nullable', 'string', 'max:255', new FacebookProfileUrl]];
    }

    /** The clean link, or null to clear. */
    public function normalizedUrl(): ?string
    {
        return FacebookUrl::normalize($this->validated('facebook_url'));
    }
}
