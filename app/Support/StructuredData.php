<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Support\Collection;

/**
 * Schema.org JSON-LD for Google (Organization, WebSite, each church, breadcrumbs).
 * Built only from the branches table and config/ministry.php, so it never claims a place the ministry does not serve.
 */
final class StructuredData
{
    /** Search names people use for the ministry. Plain variations of its own name, not other places. */
    public const ALTERNATE_NAMES = ['COG Audio', 'CogAudio', 'COG Audio Dasmariñas', 'Church of God Audio Ministry'];

    /** @param  Collection<int, Branch>  $churches */
    public static function site(Collection $churches): array
    {
        $home = route('home');

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $home.'#website',
                    'url' => $home,
                    'name' => config('ministry.name'),
                    'alternateName' => self::ALTERNATE_NAMES,
                    'inLanguage' => 'en',
                    'publisher' => ['@id' => $home.'#organization'],
                ],
                self::organization($churches),
            ],
        ];
    }

    /** @param  Collection<int, Branch>  $churches */
    public static function organization(Collection $churches): array
    {
        $home = route('home');

        return array_filter([
            '@type' => 'Organization',
            '@id' => $home.'#organization',
            'name' => config('ministry.name'),
            'alternateName' => self::ALTERNATE_NAMES,
            'url' => $home,
            'logo' => asset('images/logo-full.png'),
            'image' => asset('images/cover-1200.webp'),
            'description' => config('ministry.name').' cares for the sound, stage, and livestream of Church of God services in Cavite.',
            'email' => config('ministry.email'),
            'sameAs' => array_values(array_filter([config('ministry.facebook_url')])),
            'areaServed' => $churches->isNotEmpty() ? ['@type' => 'AdministrativeArea', 'name' => 'Cavite, Philippines'] : null,
            'subOrganization' => $churches->map(fn (Branch $church) => self::church($church, withContext: false))->values()->all() ?: null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    public static function church(Branch $church, bool $withContext = true): array
    {
        $data = array_filter([
            '@context' => $withContext ? 'https://schema.org' : null,
            '@type' => 'Church',
            '@id' => route('churches.show', $church).'#church',
            'name' => $church->name,
            'alternateName' => ChurchPages::alsoKnownAs($church) ?: null,
            'url' => route('churches.show', $church),
            'image' => $church->logoUrl(),
            'address' => filled($church->address) ? array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $church->address,
                'addressLocality' => ChurchPages::city($church),
                'addressRegion' => 'Cavite',
                'addressCountry' => 'PH',
            ]) : null,
            'geo' => $church->hasCoordinates() ? [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $church->latitude,
                'longitude' => (float) $church->longitude,
            ] : null,
            'hasMap' => $church->safeMapUrl(),
            'sameAs' => array_values(array_filter([$church->safeFacebookUrl()])) ?: null,
            'parentOrganization' => $withContext ? ['@id' => route('home').'#organization'] : null,
        ], fn ($value) => $value !== null);

        return $data;
    }

    /** @param  array<int, array{0: string, 1: string}>  $trail  [name, url] pairs, home first. */
    public static function breadcrumbs(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($trail)->values()->map(fn (array $step, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $step[0],
                'item' => $step[1],
            ])->all(),
        ];
    }

    /** Safe inside a <script type="application/ld+json"> tag: no "</script>" can break out. */
    public static function encode(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}
