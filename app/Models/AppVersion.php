<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Version rules for one app (android or ios), set on Admin > App versions (App\Filament\Pages\AppVersions).
 * latest_version / minimum_version: Android versionCode or iPhone CFBundleVersion. download_url: the Android .apk, or the iPhone
 * Ad Hoc manifest (.plist). force_update: every phone below the latest must update, not only those below the minimum.
 */
class AppVersion extends Model
{
    public const PLATFORMS = ['android', 'ios'];

    protected $fillable = [
        'platform', 'latest_version', 'latest_version_name', 'minimum_version', 'download_url', 'message', 'force_update', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'latest_version' => 'integer',
            'minimum_version' => 'integer',
            'force_update' => 'boolean',
        ];
    }

    /** The saved rules for one app, or null when the admin never saved them (or the table is not there yet). */
    public static function for(string $platform): ?self
    {
        try {
            return static::query()->where('platform', $platform)->first();
        } catch (QueryException) {
            return null;
        }
    }
}
