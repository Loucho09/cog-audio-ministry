<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(BranchFactory::class)]
class Branch extends Model
{
    use HasFactory;

    // is_main is intentionally NOT fillable: only seeders or super-admin code may set it explicitly.
    protected $fillable = ['name', 'slug', 'address', 'contact_number', 'email', 'facebook_url', 'latitude', 'longitude', 'map_url', 'logo_path',
        'arrival_alerts_on', 'arrival_radius', 'arrival_title', 'arrival_message', 'arrival_link', 'arrival_cooldown_hours'];

    /** Arrival alert sizes in metres the admin can pick. Below 50 m phones are not reliable. */
    public const ARRIVAL_RADII = [50, 100];

    /** Hours before the same member gets the same church's welcome again. */
    public const ARRIVAL_COOLDOWNS = [6, 12, 24, 72];

    /** Logo shown on the homepage map when a branch has none (the Church of God logo). */
    public const DEFAULT_LOGO = 'images/cog-church-logo-256.png';

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'arrival_alerts_on' => 'boolean',
            'arrival_radius' => 'integer',
            'arrival_cooldown_hours' => 'integer',
        ];
    }

    /** True when the branch can be placed on the homepage map. */
    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Hosts a branch map link may point to (plus any subdomain of google.com). */
    public const MAP_HOSTS = ['google.com', 'maps.app.goo.gl', 'goo.gl'];

    /** True for an https Google Maps link (scheme check is case-insensitive). Shared by the Filament form and safeMapUrl(). */
    public static function isAllowedMapUrl(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/[\s\x00-\x1F\x7F\x5C]/', $url) || ! str_starts_with(strtolower($url), 'https://')) {
            return false;
        }

        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');

        return in_array($host, self::MAP_HOSTS, true) || str_ends_with($host, '.google.com');
    }

    /** True for a relative path inside public/ (e.g. images/churches/trece.webp). No URLs, no "..", no backslashes or control characters. */
    public static function isSafeLogoPath(?string $path): bool
    {
        $path = (string) $path;

        return strlen($path) <= 255
            && preg_match('#^[A-Za-z0-9_-][A-Za-z0-9_./-]*\z#', $path) === 1
            && ! str_contains($path, '..')
            && ! str_contains($path, '//');
    }

    /** Google Maps link for public pages: an allowed https map link, otherwise null. */
    public function safeMapUrl(): ?string
    {
        return self::isAllowedMapUrl($this->map_url) ? trim((string) $this->map_url) : null;
    }

    /** Directions link: the saved Google Maps link, else the pin, else a search for the address; null when none is set. */
    public function directionsUrl(): ?string
    {
        if ($url = $this->safeMapUrl()) {
            return $url;
        }

        $query = $this->hasCoordinates() ? $this->latitude.','.$this->longitude : rawurlencode(trim((string) $this->address));

        return $query === '' ? null : 'https://www.google.com/maps/search/?api=1&query='.$query;
    }

    /** Public logo URL from a safe relative public path; otherwise the default Church of God logo. */
    public function logoUrl(): string
    {
        $path = trim((string) $this->logo_path);

        return asset(self::isSafeLogoPath($path) ? $path : self::DEFAULT_LOGO);
    }

    /**
     * Square crop (x,y,size in image pixels) of the round map pin, or null to use the centred square of the image.
     * The bundled church posters (images/churches/*) have the logo at 245,80 (600px).
     */
    public function logoCrop(): ?string
    {
        return str_starts_with(ltrim(trim((string) $this->logo_path), '/'), 'images/churches/') ? '245,80,600' : null;
    }

    /** Facebook link for public pages: https only, otherwise null (never render javascript: or http: links). */
    public function safeFacebookUrl(): ?string
    {
        $url = trim((string) $this->facebook_url);

        return str_starts_with(strtolower($url), 'https://') ? $url : null;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function galleryImages(): HasMany
    {
        return $this->hasMany(GalleryImage::class);
    }

    public function teamMembers(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function activeServices(): HasMany
    {
        return $this->services()->active()->ordered();
    }

    public function scopeMain(Builder $query): Builder
    {
        return $query->where('is_main', true);
    }

    public static function mainBranch(): ?self
    {
        return static::main()->first();
    }
}
