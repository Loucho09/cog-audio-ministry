<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Live notification pop-up data (brain/Features/live-notifications.md). Always scoped to the given user's own notifications.
 * Notification ids are UUIDs (not ordered), so "newer than" uses created_at of the "after" notification; ties in the same second
 * are returned too and the page skips ids it already knows. page() reads once per request.
 */
final class LiveNotices
{
    /** Most items returned per check, and how many the bell lists. */
    public const LIMIT = 5;

    /**
     * The newest notifications and the unread count for this page load (2 queries, once per request), shared by the bell and the pop-up.
     *
     * @return array{latest: Collection<int, DatabaseNotification>, unread: int}
     */
    public function page(User $user): array
    {
        // Kept on the current request, so a later request (or test request) always reads fresh data.
        $attributes = request()->attributes;
        $key = 'live-notices.page.'.$user->id;

        if (! $attributes->has($key)) {
            $attributes->set($key, [
                'latest' => $user->notifications()->limit(self::LIMIT)->get(),
                'unread' => $user->unreadNotifications()->count(),
            ]);
        }

        return $attributes->get($key);
    }

    /**
     * What the page knows at load: the unread count, the newest id (first "after") and the ids sharing the newest second
     * (taken from the newest LIMIT; more than LIMIT notifications in one second is not expected).
     *
     * @return array{unread: int, after: ?string, known: list<string>}
     */
    public function snapshot(User $user): array
    {
        ['latest' => $latest, 'unread' => $unread] = $this->page($user);
        $newest = $latest->first();

        return [
            'unread' => $unread,
            'after' => $newest?->id,
            'known' => $newest
                ? $latest->filter(fn (DatabaseNotification $n) => $n->created_at?->equalTo($newest->created_at))->pluck('id')->values()->all()
                : [],
        ];
    }

    /**
     * Notifications newer than "after" (or the newest ones when null), newest first, at most LIMIT. "more" is true when there were
     * more than LIMIT new ones (the page then points to the notifications page). Usually 3 queries: anchor, items, unread count.
     *
     * @return array{unread: int, latest: ?string, more: bool, items: list<array{id: string, title: string, text: string, url: string, sent: ?string}>}
     */
    public function since(User $user, ?string $after): array
    {
        $anchor = $after !== null ? $user->notifications()->whereKey($after)->first() : null;
        $found = collect();

        if ($after === null || $anchor) {
            $query = $user->notifications()->limit(self::LIMIT + 1);
            $found = $anchor
                ? $query->where('created_at', '>=', $anchor->created_at)->whereKeyNot($anchor->id)->get()
                : $query->get();
        }

        // The newest id: the first item when there are new ones, else the anchor (nothing newer exists), else one look-up.
        $latest = $found->first()?->id ?? $anchor?->id ?? ($after === null ? null : $user->notifications()->value('id'));

        return [
            'unread' => $user->unreadNotifications()->count(),
            'latest' => $latest,
            'more' => $found->count() > self::LIMIT,
            'items' => $found->take(self::LIMIT)->map(fn (DatabaseNotification $n) => $this->item($n))->values()->all(),
        ];
    }

    /** @return array{id: string, title: string, text: string, url: string, sent: ?string} */
    private function item(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => NoticeText::title($notification),
            'text' => NoticeText::text($notification),
            'url' => route('notifications.read', $notification->id, absolute: false),
            'sent' => NoticeTime::sent($notification)?->toIso8601String(),
        ];
    }
}
