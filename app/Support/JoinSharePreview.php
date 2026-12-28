<?php

namespace App\Support;

/**
 * What Facebook, Messenger and X show when someone shares /join or a member's invite link (?ref=...).
 * Facebook doesn't let a site write the post text, so this is the link card: title, description and picture.
 * It is the same for everyone: no member names or details, because /join is public.
 * og:url keeps a valid invite code, because Facebook sends people to og:url, and dropping the code would lose the credit.
 */
class JoinSharePreview
{
    /** @return array{title: string, description: string, url: string, image: string, image_alt: string} */
    public static function for(mixed $ref): array
    {
        $url = Referral::resolve($ref) !== null
            ? route('join.create', ['ref' => $ref])
            : route('join.create');

        return [
            'title' => __('join.share.title', ['name' => config('ministry.name')]),
            'description' => __('join.share.description'),
            'url' => $url,
            'image' => asset('images/og-join-team.jpg'),
            'image_alt' => __('join.share.image_alt'),
        ];
    }
}
