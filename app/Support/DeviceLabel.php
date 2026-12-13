<?php

namespace App\Support;

/** Reads a browser's user agent into plain words for "Where you're signed in". Only the browser and system names are kept. */
final class DeviceLabel
{
    public const PHONE = 'phone';

    public const TABLET = 'tablet';

    public const COMPUTER = 'computer';

    /** @return array{browser: string, platform: ?string, kind: string} */
    public static function parse(?string $agent): array
    {
        $agent = (string) $agent;

        $browser = match (true) {
            str_contains($agent, 'COGAudioApp') => 'COG Audio app',
            (bool) preg_match('/\bEdg(e|A|iOS)?\//', $agent) => 'Edge',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            (bool) preg_match('/\bOPR\/|Opera/', $agent) => 'Opera',
            (bool) preg_match('/Firefox\/|FxiOS/', $agent) => 'Firefox',
            (bool) preg_match('/CriOS|Chrome\//', $agent) => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        [$platform, $kind] = match (true) {
            str_contains($agent, 'iPad') => ['iPad', self::TABLET],
            (bool) preg_match('/iPhone|iPod/', $agent) => ['iPhone', self::PHONE],
            str_contains($agent, 'Android') => ['Android', str_contains($agent, 'Mobile') ? self::PHONE : self::TABLET],
            str_contains($agent, 'CrOS') => ['ChromeOS', self::COMPUTER],
            str_contains($agent, 'Windows') => ['Windows', self::COMPUTER],
            (bool) preg_match('/Macintosh|Mac OS X/', $agent) => ['Mac', self::COMPUTER],
            str_contains($agent, 'Linux') => ['Linux', self::COMPUTER],
            default => [null, self::COMPUTER],
        };

        return ['browser' => $browser, 'platform' => $platform, 'kind' => $kind];
    }

    public static function text(?string $browser, ?string $platform): string
    {
        if (blank($browser) || $browser === 'Browser') {
            return filled($platform) ? __('terms.devices.browser_on', ['platform' => $platform]) : __('terms.devices.unknown');
        }

        return filled($platform) ? __('terms.devices.on', ['browser' => $browser, 'platform' => $platform]) : $browser;
    }
}
