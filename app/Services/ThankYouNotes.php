<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\ThankYouNote;
use App\Models\User;
use App\Notifications\ThankYouNoteReceived;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Thank-you notes and the branch Thanks wall (brain/Features/thank-you-notes.md). Every rule lives here; the policy,
 * controller, member views and Filament only call this.
 *
 * Who may thank whom: a member thanks a member they served with (both accepted) at an event that started in the last
 * 14 days; a branch-admin thanks any member of their branch; the super-admin any member. Nobody thanks themselves,
 * and only members (not admins, not guests) get notes. Up to 10 notes per sender a day.
 */
class ThankYouNotes
{
    public const WINDOW_DAYS = 14;

    public const DAILY_LIMIT = 10;

    public function canThank(User $sender, User $recipient): bool
    {
        if ($sender->is($recipient) || $recipient->branch_id === null || ! $recipient->hasRole('member') || $recipient->isAdminRole()) {
            return false;
        }

        if ($sender->hasRole('super-admin')) {
            return true;
        }

        if ($sender->hasRole('branch-admin')) {
            return $sender->branch_id !== null && $sender->branch_id === $recipient->branch_id;
        }

        return $this->sharedEvents($sender, $recipient)->isNotEmpty();
    }

    /** Events in the window that both served (accepted), newest first. */
    public function sharedEvents(User $sender, User $recipient): Collection
    {
        return $this->recentEvents()
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $sender->id)->where('status', DutyStatus::Accepted))
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $recipient->id)->where('status', DutyStatus::Accepted))
            ->get();
    }

    /**
     * Save a note and tell the recipient in Alerts (database only, no email).
     * $event is kept only when it fits: one both served for a member, one the recipient served for an admin.
     *
     * @throws AuthorizationException when the sender may not thank this person
     * @throws ValidationException (key "body") when the note is empty, too long, or the daily limit is reached
     */
    public function send(User $sender, User $recipient, string $body, ?Event $event = null): ThankYouNote
    {
        if (! $this->canThank($sender, $recipient)) {
            throw new AuthorizationException;
        }

        $body = trim($body);

        if ($body === '' || mb_strlen($body) > ThankYouNote::MAX_LENGTH) {
            throw ValidationException::withMessages(['body' => __('thanks.body_invalid', ['max' => ThankYouNote::MAX_LENGTH])]);
        }

        $key = 'thank-you-notes:'.$sender->id;

        if (RateLimiter::tooManyAttempts($key, self::DAILY_LIMIT)) {
            throw ValidationException::withMessages(['body' => __('thanks.limit', ['count' => self::DAILY_LIMIT])]);
        }

        $note = ThankYouNote::create([
            'branch_id' => $recipient->branch_id,
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'event_id' => $this->eventFor($sender, $recipient, $event)?->id,
            'body' => $body,
        ]);

        RateLimiter::hit($key, 86400);
        $recipient->notify(new ThankYouNoteReceived($note->setRelation('sender', $sender)));

        return $note;
    }

    /**
     * Services the member served in the window, each with the members who served beside them (guests left out).
     *
     * @return Collection<int, array{event: Event, people: Collection<int, User>}>
     */
    public function teammates(User $member): Collection
    {
        return $this->recentEvents()
            ->whereHas('assignments', fn ($q) => $q->where('user_id', $member->id)->where('status', DutyStatus::Accepted))
            ->with(['assignments' => fn ($q) => $q->where('status', DutyStatus::Accepted)->whereNotNull('user_id')->where('user_id', '!=', $member->id)->with('user.roles')])
            ->get()
            ->map(fn (Event $event) => [
                'event' => $event,
                'people' => $event->assignments
                    ->map(fn (DutyAssignment $a) => $a->user)
                    ->filter(fn (?User $u) => $u !== null && $u->branch_id !== null && $u->hasRole('member') && ! $u->isAdminRole())
                    ->unique('id')
                    ->sortBy('name')
                    ->values(),
            ])
            ->filter(fn (array $row) => $row['people']->isNotEmpty())
            ->values();
    }

    /** The viewer's branch wall, newest first (super-admin: every branch). Hidden notes are left out. */
    public function wall(User $viewer, int $perPage = 10): LengthAwarePaginator
    {
        return ThankYouNote::query()
            ->visibleTo($viewer)
            ->shown()
            ->with(['sender', 'recipient', 'event'])
            ->latest()
            ->latest('id')
            ->paginate($perPage, pageName: 'thanks');
    }

    /** The newest notes a member got, for the home card. */
    public function received(User $member, int $limit = 3): Collection
    {
        return ThankYouNote::query()
            ->where('recipient_id', $member->id)
            ->shown()
            ->with(['sender', 'event'])
            ->latest()
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function hide(ThankYouNote $note, User $by): void
    {
        $note->forceFill(['hidden_at' => now(), 'hidden_by' => $by->id])->save();
    }

    public function unhide(ThankYouNote $note): void
    {
        $note->forceFill(['hidden_at' => null, 'hidden_by' => null])->save();
    }

    private function eventFor(User $sender, User $recipient, ?Event $event): ?Event
    {
        if ($sender->isAdminRole()) {
            $served = $event !== null && $event->assignments()->where('user_id', $recipient->id)->where('status', DutyStatus::Accepted)->exists();

            return $served ? $event : null;
        }

        $shared = $this->sharedEvents($sender, $recipient);

        return $shared->firstWhere('id', $event?->id) ?? $shared->first();
    }

    /** Events that started in the last WINDOW_DAYS days and have already started, newest first. */
    private function recentEvents()
    {
        return Event::query()
            ->whereBetween('starts_at', [now()->subDays(self::WINDOW_DAYS), now()])
            ->orderByDesc('starts_at');
    }
}
