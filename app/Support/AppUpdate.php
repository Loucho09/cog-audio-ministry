<?php

namespace App\Support;

use App\Models\AppVersion;

/**
 * Whether an installed app must, may or need not update (brain/Features/android-app.md, "App version control").
 * The rules come from Admin > App versions; until the admin saves them, from the environment: Android then asks every older phone to
 * update (as before), iPhone asks no one. Versions are whole numbers (Android versionCode, iPhone CFBundleVersion), so comparing is exact.
 */
final class AppUpdate
{
    public const FORCE = 'force';

    public const OPTIONAL = 'optional';

    public const UP_TO_DATE = 'up_to_date';

    /**
     * @return array{status: string, latest_version: int, latest_version_name: ?string, minimum_version: int, message: ?string, download_url: ?string}
     */
    public static function check(string $platform, int $installed): array
    {
        $saved = AppVersion::for($platform);
        $latest = $platform === 'ios' ? IphoneApp::latestVersion() : AndroidApp::latestVersion();
        // Nothing to download means nothing to ask for, whatever the minimum says.
        $minimum = $latest === 0 ? 0 : min($latest, $saved ? ($saved->force_update ? $latest : $saved->minimum_version) : ($platform === 'ios' ? 0 : $latest));

        return [
            'status' => $installed < $minimum ? self::FORCE : ($installed < $latest ? self::OPTIONAL : self::UP_TO_DATE),
            'latest_version' => $latest,
            'latest_version_name' => $platform === 'ios' ? $saved?->latest_version_name : AndroidApp::latestVersionName(),
            'minimum_version' => $minimum,
            'message' => $latest > 0 ? $saved?->message : null,
            'download_url' => $latest === 0 ? null : ($platform === 'ios' ? IphoneApp::installUrl() : AndroidApp::downloadUrl()),
        ];
    }
}
