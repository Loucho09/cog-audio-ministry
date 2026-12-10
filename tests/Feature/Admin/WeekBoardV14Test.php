<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\User;
use App\Services\WeekBoard;
use Carbon\CarbonImmutable;

// V14 week board (S5a): app column cards, pill seats, phone snap scroller, the picker in an x-sheet with the same forms.

/** @return array{0: Event, 1: DutyRole} */
function v14bEvent(Branch $branch, CarbonImmutable $monday, int $day, string $time, string $name, string $roleName = 'Camera'): array
{
    $start = $monday->addDays($day)->setTimeFromTimeString($time);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => $roleName]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);

    return [$event, $role];
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    $this->url = fn (array $extra = []) => route('roster.board', ['week' => $this->monday->toDateString()] + $extra);
});

it('renders each service as a frosted card with pill seats and status tags (blue = open, red = cover)', function () {
    [$cover, $coverRole] = v14bEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night', 'Sound');
    [$open] = v14bEvent($this->branch, $this->monday, 5, '17:30', 'Empowered Night');
    $duty = DutyAssignment::factory()->create(['event_id' => $cover->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $coverRole->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::SwapRequested]);
    DutySwap::create(['branch_id' => $this->branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id, 'claimed_by' => User::factory()->member($this->branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now()]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    $board = str($html)->after('data-board-columns')->before('data-board-bar')->toString();
    expect($board)->toMatch('#data-board-event="'.$open->id.'" data-board-column[^>]*data-enter\s+class="rx-card rx-ev#')
        ->toMatch('#data-column-tag="cover" class="rx-tag is-cover text-live">1 cover#')
        ->toMatch('#data-column-tag="empty" class="rx-tag is-need">1 needs someone#')
        ->toMatch('~<a href="[^"]*pick='.$open->id.'-[^"]*#picker"[^>]*aria-label="Add someone for Camera, [^"]*"\s+class="rx-seat is-empty"~')
        ->not->toContain('text-warn')
        ->not->toContain('rounded-console')
        ->not->toMatch('/#[0-9a-fA-F]{6}\b/');
});

it('shows every service as a card in one list (no sideways scroller), each with a date tile and a download toggle', function () {
    [$a] = v14bEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night');
    [$b] = v14bEvent($this->branch, $this->monday, 2, '19:00', 'Salvation Night', 'Lights');

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    expect($html)->not->toContain('data-week-scroller')->not->toContain('data-service-chip')
        ->toMatch('#<ul class="rx-board" data-board-columns#')
        ->toMatch('#data-board-event="'.$a->id.'".*?<span class="rx-dtile" aria-hidden="true"><small>'.$a->starts_at->timezone(config('app.timezone'))->format('D').'</small>#s')
        ->toContain('data-select-event="'.$a->id.'"')->toContain('data-select-event="'.$b->id.'"');
});

it('opens the picker in an x-sheet that posts the same assign and guest forms', function () {
    [$event, $role] = v14bEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night');
    $carlo = User::factory()->member($this->branch)->create(['name' => 'Carlo']);

    $html = $this->actingAs($this->admin)->get(($this->url)(['pick' => $event->id.'-'.$role->id]))->assertOk()->getContent();

    $sheet = str($html)->after('x-data="sheet(&#039;picker&#039;)"')->before('data-board-bar')->toString();
    expect($sheet)->not->toBe('')
        ->toContain('data-sheet="picker"')->toContain('role="dialog"')->toContain('data-picker')
        ->toContain('Who does Camera?')
        ->toContain('action="'.route('roster.assign').'" data-submit-guard')
        ->toContain('name="_token"')
        ->toContain('name="week" value="'.$this->monday->toDateString().'"')
        ->toContain('name="event_id" value="'.$event->id.'"')
        ->toContain('name="duty_role_id" value="'.$role->id.'"')
        ->toContain('name="user_ids[]" value="'.$carlo->id.'"')
        ->toContain('action="'.route('roster.guest').'" data-submit-guard')
        ->toContain('name="guest_name"');

    // The same form still assigns.
    $this->post(route('roster.assign'), ['week' => $this->monday->toDateString(), 'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $carlo->id])
        ->assertRedirect(($this->url)());
    expect(DutyAssignment::query()->where('user_id', $carlo->id)->where('event_id', $event->id)->exists())->toBeTrue();
});

it('keeps the super-admin branch picker as a pill form and sends the branch with the picker forms', function () {
    $other = Branch::factory()->create(['name' => 'Beta']);
    [$event, $role] = v14bEvent($other, $this->monday, 1, '19:00', 'Beta Night');
    $super = User::factory()->superAdmin()->create();

    $html = $this->actingAs($super)->get(($this->url)(['branch' => $other->id, 'pick' => $event->id.'-'.$role->id]))->assertOk()
        ->assertSee('Beta Night')->getContent();

    expect($html)->toMatch('#<form method="GET" action="[^"]*" class="rx-branch">.*?<select id="board-branch" name="branch"#s')
        ->toMatch('#<option value="'.$other->id.'" selected>Beta</option>#')
        ->toContain('name="branch" value="'.$other->id.'"');
});

it('keeps branch admins off another branch board, and members and visitors off the board', function () {
    $other = Branch::factory()->create();
    $this->actingAs($this->admin)->get(($this->url)(['branch' => $other->id]))->assertForbidden();
    $this->actingAs(User::factory()->member($this->branch)->create())->get(($this->url)())->assertForbidden();
    auth()->logout();
    $this->get(($this->url)())->assertRedirect(route('login'));
});
