<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\DutySwapUpdated;
use App\Services\MemberTodo;
use App\Support\TodoItem;
use Illuminate\Support\Str;

function todoFor(User $member): array
{
    return app(MemberTodo::class)->for($member)->all();
}

function todoKinds(User $member): array
{
    return array_map(fn (TodoItem $i) => $i->kind, todoFor($member));
}

function todoDuty(User $member, DutyStatus $status, string $start = '09:00', string $end = '11:00'): DutyAssignment
{
    [$event, $role] = rosterEvent($start, $end);
    $event->update(['branch_id' => $member->branch_id]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id,
        'duty_role_id' => $role->id,
        'user_id' => $member->id,
        'status' => $status,
    ]);
}

function todoNotice(User $member, string $type, array $data, bool $read = false): void
{
    $member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => $type,
        'data' => $data,
        'read_at' => $read ? now() : null,
    ]);
}

it('returns an empty list when there is nothing to do', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    expect(todoFor($member))->toBe([]);
});

it('asks for a reply on an assigned duty with an Accept post button', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $duty = todoDuty($member, DutyStatus::Assigned);

    $items = todoFor($member);

    expect($items)->toHaveCount(1)
        ->and($items[0]->kind)->toBe('duty-reply')
        ->and($items[0]->tone)->toBe('needs-you')
        ->and($items[0]->actionMethod)->toBe('post')
        ->and($items[0]->actionUrl)->toBe(route('duties.accept', $duty))
        ->and($items[0]->actionLabel)->toBe('Accept');
});

it('ignores duties that are declined or belong to someone else', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $other = User::factory()->member($branch)->create();

    todoDuty($member, DutyStatus::Declined);
    todoDuty($other, DutyStatus::Assigned);

    expect(todoFor($member))->toBe([]);
});

it('shows a next-duty card only for an accepted duty within 48 hours', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $duty = todoDuty($member, DutyStatus::Accepted);
    $duty->event->update(['starts_at' => now()->addHours(20), 'ends_at' => now()->addHours(22)]);

    expect(todoKinds($member))->toBe(['next-duty']);

    $duty->event->update(['starts_at' => now()->addDays(5), 'ends_at' => now()->addDays(5)->addHours(2)]);

    expect(todoKinds($member))->toBe([]);
});

it('counts duties in the member branch that need cover, not own offers', function () {
    [$swap, $duty] = openSwap();
    $member = User::factory()->member($duty->event->branch)->create();

    $items = todoFor($member);
    expect($items)->toHaveCount(1)
        ->and($items[0]->kind)->toBe('cover-requests')
        ->and($items[0]->title)->toContain('1');

    // The person who offered it is not asked to cover their own duty.
    expect(todoKinds($duty->user))->not->toContain('cover-requests');
});

it('does not ask members of another branch to cover', function () {
    openSwap();
    $outsider = User::factory()->member(Branch::factory()->create())->create();

    expect(todoKinds($outsider))->toBe([]);
});

it('skips cover requests that overlap their own duty or a day they cannot serve', function () {
    [$swap, $duty] = openSwap('09:30', '11:00');
    $branch = $duty->event->branch;

    $busy = User::factory()->member($branch)->create();
    todoDuty($busy, DutyStatus::Accepted, '10:00', '12:00');
    expect(todoKinds($busy))->not->toContain('cover-requests');

    $away = User::factory()->member($branch)->create();
    MemberUnavailability::create([
        'user_id' => $away->id,
        'branch_id' => $branch->id,
        'date' => $duty->event->starts_at->copy()->timezone(config('app.timezone'))->toDateString(),
        'part' => 'whole_day',
    ]);
    expect(todoKinds($away))->not->toContain('cover-requests');
});

it('lists an unread swap result and drops it once read', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    todoNotice($member, DutySwapUpdated::class, ['type' => 'swap_approved', 'message' => 'Your swap was approved.', 'url' => '/dashboard']);
    todoNotice($member, DutySwapUpdated::class, ['type' => 'swap_rejected', 'message' => 'Old news.', 'url' => '/dashboard'], read: true);

    $items = todoFor($member);

    expect($items)->toHaveCount(1)
        ->and($items[0]->kind)->toBe('swap-result')
        ->and($items[0]->hint)->toBe('Your swap was approved.')
        ->and($items[0]->actionMethod)->toBe('post')
        ->and($items[0]->actionUrl)->toContain('/notifications/');
});

it('lists unread live announcements for the member branch and all branches only', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();

    $own = Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Own']);
    $all = Announcement::factory()->allBranches()->create(['title' => 'All']);
    $elsewhere = Announcement::factory()->create(['title' => 'Elsewhere']);
    $expired = Announcement::factory()->expired()->create(['branch_id' => $branch->id, 'title' => 'Expired']);
    $readOne = Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Read']);

    foreach ([$own, $all, $elsewhere, $expired] as $a) {
        todoNotice($member, AnnouncementPosted::class, ['type' => 'announcement', 'announcement_id' => $a->id]);
    }
    todoNotice($member, AnnouncementPosted::class, ['type' => 'announcement', 'announcement_id' => $readOne->id], read: true);

    $titles = collect(todoFor($member))->where('kind', 'announcement')->pluck('title')->sort()->values()->all();

    expect($titles)->toBe(['All', 'Own']);
});

it('never shows another member notifications', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $other = User::factory()->member($branch)->create();
    todoNotice($other, DutySwapUpdated::class, ['type' => 'swap_approved', 'message' => 'Not yours.', 'url' => '/dashboard']);

    expect(todoFor($member))->toBe([]);
});

it('lists borrowed gear, overdue as needs-you and the rest as waiting', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();

    $late = EquipmentItem::factory()->create(['branch_id' => $branch->id]);
    $ontime = EquipmentItem::factory()->create(['branch_id' => $branch->id]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $late->id, 'user_id' => $member->id, 'due_at' => now()->subDay()]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $ontime->id, 'user_id' => $member->id, 'due_at' => now()->addDay()]);
    EquipmentLoan::factory()->returned()->create(['user_id' => $member->id]);

    $items = todoFor($member);

    expect($items)->toHaveCount(2)
        ->and($items[0]->tone)->toBe('needs-you')
        ->and($items[0]->actionUrl)->toBe(route('equipment.scan', $late))
        ->and($items[0]->actionMethod)->toBe('get')
        ->and($items[1]->tone)->toBe('waiting');
});

it('orders needs-you before waiting before done', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();

    $item = EquipmentItem::factory()->create(['branch_id' => $branch->id]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => $member->id, 'due_at' => now()->addDay()]);
    $next = todoDuty($member, DutyStatus::Accepted, '09:00', '11:00');
    $next->event->update(['starts_at' => now()->addHours(20), 'ends_at' => now()->addHours(22)]);
    todoDuty($member, DutyStatus::Assigned, '14:00', '16:00');

    expect(array_map(fn (TodoItem $i) => $i->tone, todoFor($member)))->toBe(['needs-you', 'waiting', 'done']);
});

it('handles a member with no branch', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $member->forceFill(['branch_id' => null])->save();
    Announcement::factory()->allBranches()->create();

    expect(todoFor($member->fresh()))->toBe([]);
});
