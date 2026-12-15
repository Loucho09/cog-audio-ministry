<?php

namespace App\Support;

use App\Models\AppVersion;
use Illuminate\Http\Request;

/** Facts about the COG Audio iPhone app (config/ministry.php, 'iphone'): how the site knows it, opens it and installs it. */
final class IphoneApp
{
    /** Highest version number the site passes on; anything above is a typo. */
    private const HIGHEST_VERSION = 2_100_000_000;

    /** The app adds "COGAudioApp-iOS/<version>" to its web view's user agent (ios/). */
    public static function isApp(Request $request): bool
    {
        return str_contains((string) $request->userAgent(), 'COGAudioApp-iOS/');
    }

    /** Link that hands the code to the app. The app catches every cogaudio:// link itself. */
    public static function connectUrl(string $code): string
    {
        return self::scheme().'://connect?code='.rawurlencode($code);
    }

    /** Link that opens the app's alarm screen. */
    public static function alarmUrl(): string
    {
        return self::scheme().'://alarm';
    }

    /** Ad Hoc install link (itms-services) for the https manifest .plist, or null while there is no good manifest address. */
    public static function installUrl(): ?string
    {
        $saved = AppVersion::for('ios');
        $manifest = trim((string) ($saved ? $saved->download_url : config('ministry.iphone.manifest_url')));
        $path = (string) parse_url($manifest, PHP_URL_PATH);

        if (preg_match('#\Ahttps://#i', $manifest) !== 1 || filter_var($manifest, FILTER_VALIDATE_URL) === false || ! str_ends_with(strtolower($path), '.plist')) {
            return null;
        }

        return 'itms-services://?action=download-manifest&url='.rawurlencode($manifest);
    }

    /** Version of the app members can install. 0 = unknown, also while there is nothing to install: then no app says "newer version". */
    public static function latestVersion(): int
    {
        $saved = AppVersion::for('ios');
        $version = filter_var($saved ? $saved->latest_version : config('ministry.iphone.version'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => self::HIGHEST_VERSION]]);

        return self::installUrl() === null || $version === false ? 0 : $version;
    }

    private static function scheme(): string
    {
        return (string) config('ministry.iphone.scheme');
    }
}
