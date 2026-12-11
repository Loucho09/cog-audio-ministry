<?php

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\Service;
use App\Models\User;
use App\Notifications\DutyAssigned;
use App\Services\WeekBoard;
use App\Support\Seat;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;

function wbMonday(int $weeksAhead = 2): CarbonImmutable
{
    return WeekBoard::mondayOf(now()->addWeeks($weeksAhead)->toDateString());
}

/** @return array{0: Event, 1: DutyRole} */
function wbEvent(Branch $branch, CarbonImmutable $monday, int $day = 1, string $time = '19:00', int $qty = 1, ?DutyRole $role = null, ?Service $service = null): array
{
    $start = $monday->addDays($day)->setTimeFromTimeString($time);
    $event = Event::factory()->create([
        'branch_id' => $branch->id, 'service_id' => $service?->id, 'name' => $service?->name ?? 'Revival Night',
        'starts_at' => $start, 'ends_at' => $start->addHours(2),
    ]);
    $role ??= DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => 'Camera']);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $qty]);

    return [$event, $role];
}

function wbBoard(): WeekBoard
{
    return app(WeekBoard::class);
}

function wbDuty(Event $event, DutyRole $role, User $user, DutyStatus $status): DutyAssignment
{
    return DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id, 'user_id' => $user->id, 'status' => $status]);
}

function wbAway(User $user, Event $event): void
{
    MemberUnavailability::create(['user_id' => $user->id, 'branch_id' => $event->branch_id, 'date' => $event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = wbMonday();
});

it('builds the week with seats, the empty count and the unsent count', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday, qty: 3);
    wbDuty($event, $role, User::factory()->member($this->branch)->create(), DutyStatus::Accepted);
    wbDuty($event, $role, User::factory()->member($this->branch)->create(), DutyStatus::Assigned);

    $week = wbBoard()->week($this->admin, $this->monday);

    expect($week->branch->id)->toBe($this->branch->id)
        ->and($week->cards)->toHaveCount(1)
        ->and($week->cards[0]['seats']->pluck('state')->all())->toBe([Seat::YES, Seat::WAITING, Seat::EMPTY])
        ->and($week->needsSomeone)->toBe(1)
        ->and($week->unsent)->toBe(1);
});

it('refuses a branch admin who asks for another branch, and keeps their own branch working', function () {
    $other = Branch::factory()->create();
    wbEvent($other, $this->monday);
    wbEvent($this->branch, $this->monday);

    expect(fn () => wbBoard()->week($this->admin, $this->monday, $other->id))->toThrow(AuthorizationException::class)
        ->and(wbBoard()->week($this->admin, $this->monday, $this->branch->id)->cards)->toHaveCount(1)
        ->and(wbBoard()->week($this->admin, $this->monday)->branch->id)->toBe($this->branch->id);
});

it('lets the super-admin pick a branch', function () {
    $other = Branch::factory()->create();
    wbEvent($other, $this->monday);

    $week = wbBoard()->week(User::factory()->superAdmin()->create(), $this->monday, $other->id);

    expect($week->branch->id)->toBe($other->id)->and($week->cards)->toHaveCount(1);
});

it('refuses members', function () {
    wbBoard()->week(User::factory()->member($this->branch)->create(), $this->monday);
})->throws(RosterRuleViolation::class);

it('lists candidates with free and away states, without admins or other branches', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    User::factory()->member($this->branch)->create(['name' => 'Carlo']);
    wbAway(User::factory()->member($this->branch)->create(['name' => 'Paul']), $event);
    User::factory()->branchAdmin($this->branch)->create(['name' => 'Boss']);
    User::factory()->member(Branch::factory()->create())->create(['name' => 'Stranger']);

    $rows = wbBoard()->candidates($this->admin, $event, $role);

    expect($rows->map(fn ($r) => $r['user']->name.':'.$r['state'])->all())->toBe(['Carlo:free', 'Paul:away']);
});

it('will not list candidates of another branch', function () {
    [$event, $role] = wbEvent(Branch::factory()->create(), $this->monday);

    wbBoard()->candidates($this->admin, $event, $role);
})->throws(RosterRuleViolation::class);

it('copies last week into empty seats only, and never overwrites', function () {
    $service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Revival Night']);
    [$old, $role] = wbEvent($this->branch, $this->monday->subWeek(), 1, '19:00', 2, null, $service);
    [$new] = wbEvent($this->branch, $this->monday, 1, '19:00', 2, $role, $service);
    $c = User::factory()->member($this->branch)->create();
    wbDuty($old, $role, User::factory()->member($this->branch)->create(), DutyStatus::Accepted);
    wbDuty($old, $role, User::factory()->member($this->branch)->create(), DutyStatus::Accepted);
    // This week already has C in one seat: C stays, only one seat is left to fill.
    wbDuty($new, $role, $c, DutyStatus::Accepted);
    Notification::fake();

    $count = wbBoard()->copyLastWeek($this->admin, $this->branch, $this->monday)->copied;

    $rows = DutyAssignment::query()->where('event_id', $new->id)->pluck('user_id')->all();
    expect($count)->toBe(1)->and($rows)->toContain($c->id)->and($rows)->toHaveCount(2);
    Notification::assertNothingSent();
});

it('skips people who are away when copying last week', function () {
    $service = Service::factory()->create(['branch_id' => $this->branch->id]);
    [$old, $role] = wbEvent($this->branch, $this->monday->subWeek(), 1, '19:00', 1, null, $service);
    [$new] = wbEvent($this->branch, $this->monday, 1, '19:00', 1, $role, $service);
    $away = User::factory()->member($this->branch)->create();
    wbDuty($old, $role, $away, DutyStatus::Accepted);
    wbAway($away, $new);

    expect(wbBoard()->copyLastWeek($this->admin, $this->branch, $this->monday)->copied)->toBe(0)
        ->and(DutyAssignment::query()->where('event_id', $new->id)->count())->toBe(0);
});

it('does not copy for a branch that is not the admins', function () {
    wbBoard()->copyLastWeek($this->admin, Branch::factory()->create(), $this->monday);
})->throws(AuthorizationException::class);

it('tells members once, and only those not told yet', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday, qty: 2);
    $a = User::factory()->member($this->branch)->create();
    $b = User::factory()->member($this->branch)->create();
    svc()->assign($event, $role, $a, $this->admin, notify: false);
    svc()->assign($event, $role, $b, $this->admin, notify: false);
    Notification::fake();

    expect(wbBoard()->sendToMembers($this->admin, $this->branch, $this->monday))->toBe(2);
    Notification::assertSentTo($a, DutyAssigned::class);
    Notification::assertSentTo($b, DutyAssigned::class);
});

it('does not tell people twice', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    svc()->assign($event, $role, User::factory()->member($this->branch)->create(), $this->admin, notify: false);

    expect(wbBoard()->sendToMembers($this->admin, $this->branch, $this->monday))->toBe(1)
        ->and(wbBoard()->sendToMembers($this->admin, $this->branch, $this->monday))->toBe(0)
        ->and(wbBoard()->week($this->admin, $this->monday)->unsent)->toBe(0);
});

it('does not send for another branch or for a member', function () {
    expect(fn () => wbBoard()->sendToMembers($this->admin, Branch::factory()->create(), $this->monday))->toThrow(AuthorizationException::class)
        ->and(fn () => wbBoard()->sendToMembers(User::factory()->member($this->branch)->create(), $this->branch, $this->monday))->toThrow(RosterRuleViolation::class);
});

// HTTP

it('shows the board to an admin and keeps members and visitors out', function () {
    wbEvent($this->branch, $this->monday);
    $url = route('roster.board', ['week' => $this->monday->toDateString()]);

    $this->actingAs($this->admin)->get($url)->assertOk()->assertSeeText('Week of '.$this->monday->format('M j'))->assertSee('1 needs someone')->assertSee('Camera');
    $this->actingAs(User::factory()->member($this->branch)->create())->get($url)->assertForbidden();
});

it('sends visitors to log in', function () {
    $this->get(route('roster.board'))->assertRedirect(route('login'));
});

it('opens the picker for an empty spot and strikes people who are away', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    User::factory()->member($this->branch)->create(['name' => 'Carlo']);
    wbAway(User::factory()->member($this->branch)->create(['name' => 'Paul']), $event);

    $this->actingAs($this->admin)
        ->get(route('roster.board', ['week' => $this->monday->toDateString(), 'pick' => $event->id.'-'.$role->id]))
        ->assertOk()->assertSee('Who does Camera?')->assertSee('Free that day')->assertSee('Carlo, Free this week', false)->assertSee('Paul, Away that day', false)->assertSee('Not a member?');
});

it('assigns from the picker quietly, then tells members on Send', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $carlo = User::factory()->member($this->branch)->create();
    Notification::fake();

    $this->actingAs($this->admin)->post(route('roster.assign'), ['week' => $this->monday->toDateString(), 'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $carlo->id])
        ->assertRedirect()->assertSessionHas('status');

    expect(DutyAssignment::query()->where('user_id', $carlo->id)->value('status'))->toBe(DutyStatus::Assigned);
    Notification::assertNothingSent();

    $this->post(route('roster.send'), ['week' => $this->monday->toDateString()])->assertSessionHas('status');
    Notification::assertSentTo($carlo, DutyAssigned::class);
});

it('shows the rule message when the person is away', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $away = User::factory()->member($this->branch)->create(['name' => 'Paul']);
    wbAway($away, $event);

    $this->actingAs($this->admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $away->id])
        ->assertSessionHas('error');

    expect(DutyAssignment::count())->toBe(0);
});

it('adds a guest from the board', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);

    $this->actingAs($this->admin)->post(route('roster.guest'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'guest_name' => 'Visitor Vic'])
        ->assertSessionHas('status');

    expect(DutyAssignment::query()->where('guest_name', 'Visitor Vic')->exists())->toBeTrue();
});

it('forbids assigning on another branch and by a member', function () {
    $other = Branch::factory()->create();
    [$event, $role] = wbEvent($other, $this->monday);
    $theirMember = User::factory()->member($other)->create();

    $this->actingAs($this->admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $theirMember->id])->assertForbidden();
    $this->actingAs($this->admin)->post(route('roster.guest'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'guest_name' => 'Visitor Vic'])->assertForbidden();

    [$mine, $myRole] = wbEvent($this->branch, $this->monday);
    $member = User::factory()->member($this->branch)->create();
    $this->actingAs($member)->post(route('roster.assign'), ['event_id' => $mine->id, 'duty_role_id' => $myRole->id, 'user_id' => $member->id])->assertForbidden();
    $this->actingAs($member)->post(route('roster.copy'))->assertForbidden();
    $this->actingAs($member)->post(route('roster.send'))->assertForbidden();
    expect(DutyAssignment::count())->toBe(0);
});

it('sends once even when two sends run before the queue does anything', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $a = User::factory()->member($this->branch)->create();
    svc()->assign($event, $role, $a, $this->admin, notify: false);
    Notification::fake();

    $first = wbBoard()->sendToMembers($this->admin, $this->branch, $this->monday);
    $second = wbBoard()->sendToMembers(User::factory()->branchAdmin($this->branch)->create(), $this->branch, $this->monday);

    expect($first)->toBe(1)->and($second)->toBe(0);
    Notification::assertSentToTimes($a, DutyAssigned::class, 1);
    expect(DutyAssignment::query()->where('user_id', $a->id)->value('notified_at'))->not->toBeNull();
});

it('does not re-send a duty the assign message already told', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $a = User::factory()->member($this->branch)->create();
    Notification::fake();
    svc()->assign($event, $role, $a, $this->admin);

    expect(wbBoard()->week($this->admin, $this->monday)->unsent)->toBe(0)
        ->and(wbBoard()->sendToMembers($this->admin, $this->branch, $this->monday))->toBe(0);
    Notification::assertSentToTimes($a, DutyAssigned::class, 1);
});

it('summarises a copy: one copied, one away skipped, one service with no match', function () {
    $service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Revival Night']);
    [$old, $role] = wbEvent($this->branch, $this->monday->subWeek(), 1, '19:00', 2, null, $service);
    [$new] = wbEvent($this->branch, $this->monday, 1, '19:00', 2, $role, $service);
    wbEvent($this->branch, $this->monday, 3, '10:00', 1, $role); // nothing like it last week
    $away = User::factory()->member($this->branch)->create();
    wbDuty($old, $role, User::factory()->member($this->branch)->create(), DutyStatus::Accepted);
    wbDuty($old, $role, $away, DutyStatus::Accepted);
    wbAway($away, $new);

    $result = wbBoard()->copyLastWeek($this->admin, $this->branch, $this->monday);

    expect($result->copied)->toBe(1)->and($result->skippedAway)->toBe(1)->and($result->noMatch)->toBe(1)
        ->and($result->summary())->toBe('Copied 1 · Skipped 1 (away) · 1 service had no match');
});

it('flashes the summary from the copy button', function () {
    $this->actingAs($this->admin)->post(route('roster.copy'), ['week' => $this->monday->toDateString()])
        ->assertSessionHas('status', __('terms.board.copied_none'));
});

it('shows the spot-taken message when the spot was just filled', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $a = User::factory()->member($this->branch)->create();
    $b = User::factory()->member($this->branch)->create();
    $this->actingAs($this->admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $a->id]);

    $this->post(route('roster.assign'), ['week' => $this->monday->toDateString(), 'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $b->id])
        ->assertRedirect()->assertSessionHas('error', 'Someone just filled this spot. The board is up to date.');

    expect(DutyAssignment::count())->toBe(1);
});

it('undoes a fresh assignment and the spot is empty again', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $carlo = User::factory()->member($this->branch)->create(['name' => 'Carlo']);

    $this->actingAs($this->admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $carlo->id])
        ->assertSessionHas('undo_id');
    $duty = DutyAssignment::query()->firstOrFail();

    $this->get(route('roster.board', ['week' => $this->monday->toDateString()]))->assertSee('Carlo added to Camera.', false)->assertSee('Undo');
    $this->delete(route('roster.undo', $duty), ['week' => $this->monday->toDateString()])
        ->assertRedirect()->assertSessionHas('status', 'Undone. The spot is empty again.');

    expect(DutyAssignment::count())->toBe(0);
});

it('will not undo for another branch, after the member was told, or after 10 minutes', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $carlo = User::factory()->member($this->branch)->create();
    $duty = DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $role->id, 'user_id' => $carlo->id, 'status' => DutyStatus::Assigned, 'assigned_by' => $this->admin->id]);

    $outsider = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $this->actingAs($outsider)->delete(route('roster.undo', $duty))->assertForbidden();

    $duty->forceFill(['notified_at' => now()])->save();
    $this->actingAs($this->admin)->delete(route('roster.undo', $duty))->assertSessionHas('error');

    $duty->forceFill(['notified_at' => null, 'created_at' => now()->subMinutes(11)])->save();
    $this->delete(route('roster.undo', $duty))->assertSessionHas('error');

    expect(DutyAssignment::count())->toBe(1);
});

it('lets the admin tick each service for download and select the whole week', function () {
    [, $role] = wbEvent($this->branch, $this->monday, 1);
    wbEvent($this->branch, $this->monday, 2, '19:00', 1, $role);

    $this->actingAs($this->admin)->get(route('roster.board', ['week' => $this->monday->toDateString()]))
        ->assertOk()->assertSee('data-select-week', false)->assertSee('Select week')->assertSee('Select for download');
});

it('refuses undo when the row changed after it was loaded', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $duty = DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $role->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::Assigned, 'assigned_by' => $this->admin->id]);
    $stale = DutyAssignment::query()->find($duty->id);
    DutyAssignment::query()->whereKey($duty->id)->update(['status' => DutyStatus::Accepted->value, 'responded_at' => now()]);

    expect(fn () => wbBoard()->undoAssign($this->admin, $stale))->toThrow(RosterRuleViolation::class);
    expect(DutyAssignment::count())->toBe(1);

    DutyAssignment::query()->whereKey($duty->id)->update(['status' => DutyStatus::Assigned->value, 'responded_at' => null, 'notified_at' => now()]);
    expect(fn () => wbBoard()->undoAssign($this->admin, $stale))->toThrow(RosterRuleViolation::class);
    expect(DutyAssignment::count())->toBe(1);
});

it('will not let a second admin of the same branch undo the first admins assignment', function () {
    [$event, $role] = wbEvent($this->branch, $this->monday);
    $duty = DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $role->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::Assigned, 'assigned_by' => $this->admin->id]);
    $second = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($second)->delete(route('roster.undo', $duty))->assertSessionHas('error');

    expect(DutyAssignment::count())->toBe(1);
});
