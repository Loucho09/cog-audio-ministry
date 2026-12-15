<?php

namespace App\Models;

use App\Support\DeviceLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One browser or app signed in to an account (App\Services\SignedInDevices). */
class UserDevice extends Model
{
    protected $fillable = ['key', 'browser', 'platform', 'kind', 'agent_hash', 'country', 'last_active_at', 'revoked_at'];

    protected $hidden = ['key', 'agent_hash'];

    protected function casts(): array
    {
        return [
            'last_active_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** "Chrome on Android", or "A device" when the browser could not be read. */
    public function label(): string
    {
        return DeviceLabel::text($this->browser, $this->platform);
    }

    /** Country name in English, or null. */
    public function countryName(): ?string
    {
        if (blank($this->country)) {
            return null;
        }

        $name = class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$this->country, 'en') : '';

        return $name !== '' && $name !== $this->country ? $name : $this->country;
    }
}
