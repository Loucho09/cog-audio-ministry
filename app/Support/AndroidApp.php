<?php

namespace App\Support;

/** Facts about the COG Audio Android app (config/ministry.php, 'android'): how the site opens it, and how it proves they belong together. */
final class AndroidApp
{
    /** Link that hands the code to the app. Only the app with our package name gets it. */
    public static function connectUrl(string $code): string
    {
        return 'intent://connect?code='.rawurlencode($code).'#Intent;scheme='.config('ministry.android.scheme').';package='.config('ministry.android.package').';end';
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
