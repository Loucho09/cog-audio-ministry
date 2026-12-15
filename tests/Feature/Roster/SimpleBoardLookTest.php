<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\WeekBoard;
use Carbon\CarbonInterface;

// Simple roster slice D: step cards, three seat looks, "+ Add", kind badges.

function sblEvent(Branch $branch, CarbonInterface $start, string $name, int $spots = 1, string $kind = 'regular'): array
{
    $factory = Event::factory();
    $factory = match ($kind) {
        'special' => $factory->special(),
        'ministry' => $factory->ministry('Youth'),
        default => $factory,
    };
    $event = $factory->create(['branch_id' => $branch->id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => 'Camera '.$event->id]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $spots]);

    return [$event, $role];
}

function sblDuty(Event $event, DutyRole $role, User $user, DutyStatus $status, bool $told = false): DutyAssignment
{
    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $user->id, 'status' => $status, 'notified_at' => $told ? now() : null,
    ]);
}

/** The HTML of one step card. */
function sblStep(string $html, int $n): string
{
    preg_match('#<li data-step="'.$n.'".*?</li>#s', $html, $m);

    return $m[0] ?? '';
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    $this->url = fn (array $extra = []) => route('roster.board', ['week' => $this->monday->toDateString()] + $extra);
});

it('counts the three steps: events, filled of total and need someone, not told yet', function () {
    [$a, $roleA] = sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night', 3);
    sblEvent($this->branch, $this->monday->addDays(5)->setTime(17, 30), 'Empowered Night', 1);
    sblDuty($a, $roleA, User::factory()->member($this->branch)->create(), DutyStatus::Accepted, told: true);
    sblDuty($a, $roleA, User::factory()->member($this->branch)->create(), DutyStatus::Assigned);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    expect(sblStep($html, 1))->toContain('2 this week')->toContain('data-step-state="done"')->toContain('data-add-event-open')
        ->and(sblStep($html, 2))->toContain('2 of 4 filled')->toContain('<strong data-step-need>2 need someone</strong>')->not->toContain('text-warn')
        ->toContain('aria-label="50% of spots filled"')
        ->toContain('data-step-state="now"')->toContain('aria-current="step"')
        ->toContain('data-board-action="copy"')->toContain('Use last week')
        ->and(sblStep($html, 3))->toContain('1 not told yet')->toContain('Send (1)')->not->toMatch('#<button[^>]*\sdisabled[=\s>]#');
});

it('hides Use last week when every spot is filled and disables Send at 0', function () {
    [$event, $role] = sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night');
    sblDuty($event, $role, User::factory()->member($this->branch)->create(), DutyStatus::Accepted, told: true);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    expect(sblStep($html, 2))->toContain('1 of 1 filled')->toContain('data-step-state="done"')
        ->not->toContain('data-board-action="copy"')->not->toContain('need someone')
        ->and(sblStep($html, 3))->toContain('Everyone is told')->toContain('data-step-state="done"')
        ->toMatch('#<button[^>]*\sdisabled[^>]*>\s*<svg[^>]*>.*?</svg>\s*Send\s*</button>#s')
        ->and($html)->toContain('data-column-tag="full"')->toContain('All filled');
});

it('shows an empty week as step 1 to do, with nothing to send', function () {
    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    expect(sblStep($html, 1))->toContain('0 this week')->toContain('data-step-state="now"')
        ->and(sblStep($html, 2))->toContain('Add an event first')->not->toContain('data-board-action="copy"')
        ->and(sblStep($html, 3))->toContain('Nobody to tell yet')->toMatch('#<button[^>]*\sdisabled[=\s>]#');
});

it('shows the three seat looks: said yes, waiting (told or not sent) and "+ Add (Name can\'t)"', function () {
    [$event, $role] = sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night', 4);
    sblDuty($event, $role, User::factory()->member($this->branch)->create(['name' => 'Ana']), DutyStatus::Accepted, told: true);
    sblDuty($event, $role, User::factory()->member($this->branch)->create(['name' => 'Ben']), DutyStatus::Assigned, told: true);
    sblDuty($event, $role, User::factory()->member($this->branch)->create(['name' => 'Cris']), DutyStatus::Assigned);
    sblDuty($event, $role, User::factory()->member($this->branch)->create(['name' => 'Dina']), DutyStatus::Declined);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();
    $board = str($html)->after('data-board-columns')->toString();

    // Roster export S4 look: initials + name, role underneath, state word (no orange: needs someone is the blue dashed rx-seat is-empty).
    expect($board)->toMatch('#data-seat-look="yes"[^>]*class="rx-seat is-yes"[^>]*>.*?<b>Ana</b><small>'.$role->name.'</small>.*?Said yes#s')
        ->toMatch('#data-seat-look="waiting"[^>]*class="rx-seat is-wait"[^>]*>.*?<b>Ben</b>.*?<span>Waiting</span>#s')
        ->toMatch('#data-seat-look="waiting"[^>]*class="rx-seat is-new"[^>]*>.*?<b>Cris</b>.*?<span>Not sent</span>#s')
        ->toMatch('#data-seat-look="needs" aria-label="Add someone for [^"]*Dina can&\#039;t make it\."\s+class="rx-seat is-empty"#')
        ->toContain('+ Add')->toContain('(Dina can&#039;t)')
        ->not->toContain('border-warn')->not->toContain('bg-warn-tint')
        ->not->toContain('+ Assign')
        ->not->toContain('rounded-console');

    // The legend shows the three looks with their names.
    expect($html)->toMatch('#data-board-legend.*?Said yes.*?Waiting for reply.*?Not sent yet.*?Needs someone#s');
});

it('gives a started event no "+ Add" link', function () {
    $this->travelTo($this->monday->addDays(1)->setTime(19, 30));
    [$event, $role] = sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night');

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->assertSee('Revival Night')->getContent();

    expect($html)->not->toContain('data-assign="'.$event->id.'-'.$role->id.'"')
        ->not->toContain('pick='.$event->id.'-');
});

it('shows a kind badge for special and ministry events, none for a regular service', function () {
    sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night');
    sblEvent($this->branch, $this->monday->addDays(3)->setTime(18, 0), 'Christmas Cantata', kind: 'special');
    sblEvent($this->branch, $this->monday->addDays(4)->setTime(18, 0), 'Youth Fellowship', kind: 'ministry');

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    expect($html)->toMatch('#data-kind-badge="special" class="rx-tag is-special">Special service</span>#')
        ->toMatch('#data-kind-badge="ministry" class="rx-tag is-special">Ministry event · Youth</span>#')
        ->not->toContain('data-kind-badge="regular"');
});

it('shows the kind badge next to the event name on the member duty card and duty row', function () {
    $member = User::factory()->member($this->branch)->create();
    [$special, $roleS] = sblEvent($this->branch, now()->addDays(2)->startOfHour(), 'Christmas Cantata', kind: 'special');
    [$ministry, $roleM] = sblEvent($this->branch, now()->addDays(3)->startOfHour(), 'Youth Fellowship', kind: 'ministry');
    [$regular, $roleR] = sblEvent($this->branch, now()->addDays(4)->startOfHour(), 'Revival Night');
    sblDuty($special, $roleS, $member, DutyStatus::Assigned, told: true);
    sblDuty($ministry, $roleM, $member, DutyStatus::Accepted, told: true);
    sblDuty($regular, $roleR, $member, DutyStatus::Accepted, told: true);

    $html = $this->actingAs($member)->get('/dashboard')->assertOk()->getContent();

    preg_match('#data-duty-card=.*?</article>#s', $html, $card);
    $schedule = $this->get(route('member.page', 'duties'))->assertOk()->getContent();
    expect($card[0] ?? '')->toContain('data-kind-badge="special"')->toContain('Christmas Cantata')
        ->and($schedule)->toContain('Ministry event · Youth')
        ->and($html.$schedule)->not->toContain('data-kind-badge="regular"');
});

it('keeps the step cards on the own branch: another branch admin is refused', function () {
    sblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), 'Revival Night');
    $other = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($other)->get(($this->url)(['branch' => $this->branch->id]))->assertDontSee('Revival Night');
    $this->actingAs(User::factory()->member($this->branch)->create())->get(($this->url)())->assertForbidden();
    $this->actingAs(User::factory()->superAdmin()->create())->get(($this->url)(['branch' => $this->branch->id]))
        ->assertOk()->assertSee('data-board-steps', false)->assertSee('Revival Night');
});
