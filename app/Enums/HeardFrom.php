<?php

namespace App\Enums;

/** "How did you hear about us?" on the join form (brain/Features/how-did-you-hear.md). Optional. */
enum HeardFrom: string
{
    case Facebook = 'facebook';
    case Friend = 'friend';
    case Announcement = 'announcement';
    case Booth = 'booth';
    case Poster = 'poster';
    case Website = 'website';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Facebook => 'Facebook page or post',
            self::Friend => 'A friend or family member',
            self::Announcement => 'Church announcement',
            self::Booth => 'Saw the audio team at a service',
            self::Poster => 'Poster or QR code',
            self::Website => 'Found this website',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
