<?php

namespace App\Support;

use App\Models\AppVersion;

/** Facts about the COG Audio Android app (config/ministry.php, 'android'): how the site opens it, and how it proves they belong together. */
final class AndroidApp
{
    /** Android takes no higher versionCode. */
    private const HIGHEST_VERSION = 2_100_000_000;

    /** Link that hands the code to the app. Only the app with our package name gets it. */
    public static function connectUrl(string $code): string
    {
        return 'intent://connect?code='.rawurlencode($code).'#Intent;scheme='.config('ministry.android.scheme').';package='.config('ministry.android.package').';end';
    }

    /** Link that opens the app's alarm screen. Without the app, the browser goes to $without instead of looking in Google Play. */
    public static function alarmUrl(string $without): string
    {
        return 'intent://alarm#Intent;scheme='.config('ministry.android.scheme').';package='.config('ministry.android.package')
            .';S.browser_fallback_url='.rawurlencode($without).';end';
    }

    /** Where members download the app, or null while there is no good https address. Admin > App versions first, then the environment. */
    public static function downloadUrl(): ?string
    {
        $saved = AppVersion::for('android');
        $url = trim((string) ($saved ? $saved->download_url : config('ministry.android.download_url')));

        return preg_match('#\Ahttps://#i', $url) === 1 && filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : null;
    }

    /** versionCode of the app members can download. 0 = unknown, also while there is nothing to download: then no app says "newer version". */
    public static function latestVersion(): int
    {
        $saved = AppVersion::for('android');
        $version = filter_var($saved ? $saved->latest_version : config('ministry.android.version'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => self::HIGHEST_VERSION]]);

        return self::downloadUrl() === null || $version === false ? 0 : $version;
    }

    /** Version name of the app members can download (like "0.3"), or null when there is nothing to download or no short, plain name. */
    public static function latestVersionName(): ?string
    {
        $saved = AppVersion::for('android');
        $name = trim((string) ($saved ? $saved->latest_version_name : config('ministry.android.version_name')));

        return self::downloadUrl() !== null && preg_match('/\A[0-9A-Za-z.\-]{1,20}\z/', $name) === 1 ? $name : null;
    }

    /**
     * Content of /.well-known/assetlinks.json, or null when no valid fingerprint is set.
     *
     * @return list<array<string, mixed>>|null
     */
    public static function assetLinks(): ?array
    {
        $fingerprints = self::fingerprints();

        return $fingerprints === [] ? null : [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => config('ministry.android.package'),
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]];
    }

    /** @return list<string> valid SHA-256 fingerprints (32 pairs with colons), in capitals; anything else is left out */
    private static function fingerprints(): array
    {
        $given = array_map(fn (string $one) => strtoupper(trim($one)), explode(',', (string) config('ministry.android.cert_sha256')));

        return array_values(array_unique(array_filter($given, fn (string $one) => preg_match('/\A([0-9A-F]{2}:){31}[0-9A-F]{2}\z/', $one) === 1)));
    }
}
