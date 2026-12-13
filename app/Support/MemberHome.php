<?php

namespace App\Support;

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Services\AnnouncementPins;
use App\Services\EquipmentLoanService;
use App\Services\MemberTodo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The phone member home ("Design B") for one member. One public method; the view only prints the result.
 *
 * Reuses MemberTodo (what to do), AnnouncementPins (pins) and EquipmentLoanService (gear). Adds only the
 * mapping: which items are real action items, the next 7 days of duties with a plain status word, and which
 * unpinned announcements still have an unread notification ("Got it"). Branch scoping comes from the
 * model scopes (forMember) and the member's own rows; nothing here widens it.
 */
class MemberHome
{
    private const WEEK_DAYS = 7;

    private const EXCERPT = 140;

    private const OTHER_LIMIT = 5;

    public function __construct(
        private MemberTodo $todo,
        private AnnouncementPins $pins,
        private EquipmentLoanService $loans,
    ) {}

    public function for(User $member): MemberHomeData
    {
        $items = $this->todo->for($member);

        // Announcement items belong to "Other announcements"; only things the member must answer count here.
        $actions = $items->filter(fn (TodoItem $i) => $i->kind !== 'announcement' && $i->tone === 'needs-you')->values();
        $replies = $actions->where('kind', 'duty-reply')->values();
        $readUrls = $items->where('kind', 'announcement')->mapWithKeys(fn (TodoItem $i) => [$i->subjectId => $i->actionUrl]);

        return new MemberHomeData(
            pinned: $this->pins->pinnedFor($member)->map(fn (Announcement $a) => array_merge($this->card($a), ['readUrl' => $readUrls->get($a->id)])),
            actionCount: $actions->count(),
            current: $actions->isEmpty() ? null : $this->action($actions->first()),
            nextTitle: $actions->get(1)?->title,
            title: $this->title($replies, $actions->count()),
            replyCount: $replies->count(),
            overdueGear: $actions->where('kind', 'gear')->values(),
            nextDate: $actions->get(1)?->startsAt?->copy()->timezone(config('app.timezone'))->format('M j'),
            updates: $items->where('kind', 'swap-result')->values(),
            week: $this->week($member),
            borrowed: $this->loans->openLoansOf($member),
            announcements: Announcement::query()->with('branch')->live()->forMember($member)
                ->where('is_pinned', false)->ordered()->limit(self::OTHER_LIMIT)->get()
                ->map(fn (Announcement $a) => array_merge($this->card($a), ['readUrl' => $readUrls->get($a->id)])),
        );
    }

    /**
     * The page title: the first duty that still needs an answer as a question, else how much there is to do, else "all set".
     *
     * @param  Collection<int, TodoItem>  $replies  soonest first
     */
    private function title(Collection $replies, int $actionCount): string
    {
        return match (true) {
            $replies->isNotEmpty() => DutyDay::question($replies->first()->startsAt),
            $actionCount > 0 => trans_choice('terms.home.count', $actionCount),
            default => __('terms.todo.all_set'),
        };
    }

    /** @return array<string, mixed> */
    private function action(TodoItem $item): array
    {
        $isDuty = $item->kind === 'duty-reply';

        return [
            'kind' => $item->kind,
            'title' => $item->title,
            'meta' => $item->meta,
            'hint' => $item->hint,
            'primary' => [
                'label' => $isDuty ? __('terms.duty_card.yes') : $item->actionLabel,
                'url' => $item->actionUrl,
                'method' => $item->actionMethod,
            ],
            // "I can't" opens the full answer panel (reason, ask for cover) further down the page.
            'secondary' => $item->secondaryLabel && $item->secondaryUrl
                ? ['label' => $isDuty ? __('terms.duty_card.cant') : $item->secondaryLabel, 'url' => $item->secondaryUrl]
                : null,
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function week(User $member): Collection
    {
        $tz = config('app.timezone');

        return DutyAssignment::query()
            ->where('user_id', $member->id)
            ->whereIn('status', [DutyStatus::Assigned, DutyStatus::Accepted, DutyStatus::SwapRequested, DutyStatus::Swapped])
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>=', now())->where('starts_at', '<=', now()->addDays(self::WEEK_DAYS)))
            ->with(['event', 'dutyRole'])
            ->get()
            ->sortBy(fn (DutyAssignment $d) => $d->event->starts_at)
            ->map(function (DutyAssignment $d) use ($tz) {
                $start = $d->event->starts_at->copy()->timezone($tz);
                [$tone, $pill] = match ($d->status) {
                    DutyStatus::SwapRequested => ['cover', __('terms.duty.swap_requested')],
                    DutyStatus::Swapped => ['covered', __('terms.duty.swapped')],
                    DutyStatus::Accepted => ['confirmed', __('terms.home.confirmed')],
                    default => ['waiting', __('terms.tone.waiting')],
                };

                return [
                    'id' => $d->id,
                    'day' => $start->format('D'),
                    'number' => $start->format('d'),
                    'title' => $d->event->name,
                    'when' => $start->format('g:i A'),
                    'role' => $d->dutyRole->name,
                    'pill' => $pill,
                    'tone' => $tone,
                ];
            })
            ->values();
    }

    /** @return array<string, mixed> */
    private function card(Announcement $a): array
    {
        $plain = trim(preg_replace('/\s+/', ' ', (string) $a->body) ?? '');
        // A formatted post (body_html) shows as cleaned HTML; a picture or more than the excerpt keeps "Read more".
        $html = filled($a->body_html) ? (string) $a->richBody() : null;

        return [
            'id' => $a->id,
            'title' => $a->title,
            'date' => $a->publish_at->copy()->timezone(config('app.timezone'))->format('M d'),
            'excerpt' => Str::limit($plain, self::EXCERPT),
            'body' => (string) $a->body,
            'html' => $html,
            'truncated' => mb_strlen($plain) > self::EXCERPT || ($html !== null && str_contains($html, '<img')),
            'scope' => $a->branch?->name,
            'readUrl' => null,
            // A private message for this member: "Got it" unpins it (AnnouncementPins::unpin, recipient only).
            'private' => $a->isPrivate(),
            'dismissUrl' => $a->isPrivate() && $a->is_pinned ? route('announcements.unpin', $a) : null,
        ];
    }
}
