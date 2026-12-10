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

/** @return array{0: Event, 1: DutyRole} */
function wbpEvent(Branch $branch, CarbonImmutable $monday, int $day, string $time, string $name, string $roleName = 'Camera'): array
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

it('shows the phone board: header, step cards, one card per service in one list, + Add links and the bottom menu', function () {
    [$full, $fullRole] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night', 'Sound');
    [$open, $openRole] = wbpEvent($this->branch, $this->monday, 5, '17:30', 'Empowered Night');
    DutyAssignment::factory()->create(['event_id' => $full->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $fullRole->id, 'user_id' => User::factory()->member($this->branch)->create(['name' => 'Carlo'])->id, 'status' => DutyStatus::Accepted]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()
        ->assertSee('Roster · Alpha')
        ->assertSee($this->monday->format('M j').' – '.$this->monday->addDays(6)->format('M j'))
        ->assertSeeText('1 of 2 filled · 1 needs someone')
        ->assertSee('data-board-columns', false)
        ->assertSee('7:00 PM')->assertSee('5:30 PM')
        ->assertSee('data-board-event="'.$full->id.'" data-board-column data-filled="1" data-seats="1"', false)
        ->assertSee('data-board-event="'.$open->id.'" data-board-column data-filled="0" data-seats="1"', false)
        ->assertSee('1 of 1 filled')->assertSee('0 of 1 filled')
        ->assertSee('Carlo')->assertSee('+ Add')->assertDontSee('+ Assign')
        ->assertSee('data-assign="'.$open->id.'-'.$openRole->id.'"', false)
        ->assertDontSee('data-assign="'.$full->id.'-'.$fullRole->id.'"', false)
        ->assertSee('data-board-steps', false)
        ->assertDontSee('data-board-bar', false)
        ->assertSee('data-admin-bottom', false)->assertDontSee('data-admin-rail', false)
        ->getContent();

    // One list on every size (roster export S4): no sideways scroller or service chips any more; cards in week order.
    expect($html)->not->toContain('data-service-chip')->not->toContain('data-week-scroller')
        ->and(strpos($html, 'data-board-event="'.$full->id.'"'))->toBeLessThan(strpos($html, 'data-board-event="'.$open->id.'"'))
        // Step cards (every size, replace the old sticky bar): guarded POST forms to Copy and Send.
        ->and($html)->toMatch('#data-board-steps.*?action="'.preg_quote(route('roster.copy'), '#').'" data-submit-guard data-board-action="copy"#s')
        ->and($html)->toMatch('#data-board-steps.*?action="'.preg_quote(route('roster.send'), '#').'" data-submit-guard data-board-action="send"#s')
        // Week board is the current page in the bottom menu (the one admin nav links the plain /roster).
        ->and($html)->toMatch('#href="'.preg_quote(route('roster.board'), '#').'" data-nav-item="week-board"\s+aria-current="page"#');
});

it('opens the picker as a sheet with a search box, free people and the ones who cannot be picked', function () {
    [$event, $role] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night');
    User::factory()->member($this->branch)->create(['name' => 'Carlo']);
    $busy = User::factory()->member($this->branch)->create(['name' => 'Paul']);
    [$same] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Same time', 'Lights');
    DutyAssignment::factory()->create(['event_id' => $same->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $same->dutySlots()->value('duty_role_id'), 'user_id' => $busy->id, 'status' => DutyStatus::Accepted]);

    $html = $this->actingAs($this->admin)->get(($this->url)(['pick' => $event->id.'-'.$role->id]))->assertOk()
        ->assertSee('data-picker', false)
        ->assertSee('Who does Camera?')->assertSee('Search member')->assertSee('Free that day')->assertSee('Serving that day')
        ->assertSee('data-name="carlo"', false)->assertSee('Carlo, Free this week', false)
        ->assertSee('Paul, Also serving 7:00 PM · Lights', false)
        ->assertSee('Not a member?')->assertSee('name="guest_name"', false)
        ->getContent();

    // The seat the picker is open on is marked on the board.
    expect($html)->toMatch('#data-assign="'.$event->id.'-'.$role->id.'" data-seat-look="needs"[^>]*aria-current="true"#');
});

it('assigns, copies and sends through the board forms', function () {
    [$event, $role] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night');
    $carlo = User::factory()->member($this->branch)->create(['name' => 'Carlo']);
    $form = ['week' => $this->monday->toDateString()];

    $this->actingAs($this->admin)->post(route('roster.assign'), $form + ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $carlo->id])
        ->assertRedirect(($this->url)())->assertSessionHas('undo_id');
    $this->get(($this->url)())->assertSee('Carlo added to Camera.')->assertSee('Send (1)');

    $this->post(route('roster.copy'), $form + ['branch' => $this->branch->id])->assertRedirect()->assertSessionHas('status');
    $this->post(route('roster.send'), $form + ['branch' => $this->branch->id])->assertRedirect()->assertSessionHas('status', 'Told 1 member.');

    expect(DutyAssignment::query()->where('user_id', $carlo->id)->value('notified_at'))->not->toBeNull();
});

it('gives a branch admin a 403 for another branch board or actions, but lets the super-admin open any branch', function () {
    $other = Branch::factory()->create(['name' => 'Beta']);
    wbpEvent($other, $this->monday, 1, '19:00', 'Beta Night');

    $this->actingAs($this->admin)->get(($this->url)(['branch' => $other->id]))->assertForbidden();
    $this->post(route('roster.copy'), ['week' => $this->monday->toDateString(), 'branch' => $other->id])->assertForbidden();
    $this->post(route('roster.send'), ['week' => $this->monday->toDateString(), 'branch' => $other->id])->assertForbidden();
    $this->get(($this->url)(['branch' => $this->branch->id]))->assertOk();

    $this->actingAs(User::factory()->superAdmin()->create())->get(($this->url)(['branch' => $other->id]))
        ->assertOk()->assertSee('Roster · Beta')->assertSee('Beta Night');
});

it('keeps members and visitors off the board', function () {
    $this->actingAs(User::factory()->member($this->branch)->create())->get(($this->url)())->assertForbidden();
    auth()->logout();
    $this->get(($this->url)())->assertRedirect(route('login'));
});

it('keeps red for covers only: the readout and the card tag show covers in red, empty spots are blue (no orange)', function () {
    [$cover, $coverRole] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night', 'Sound');
    [$open] = wbpEvent($this->branch, $this->monday, 5, '17:30', 'Empowered Night');
    $duty = DutyAssignment::factory()->create(['event_id' => $cover->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $coverRole->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::SwapRequested]);
    DutySwap::create([
        'branch_id' => $this->branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id,
        'claimed_by' => User::factory()->member($this->branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
    ]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->assertSeeText('1 cover')->getContent();

    preg_match('#<a href="\#covers" data-readout-cover class="([^"]*)"#', $html, $coverLabel);
    expect($html)->not->toContain('data-readout-empty')->toContain('<strong data-step-need>1 needs someone</strong>')
        ->and($coverLabel[1])->toContain('text-live');

    $board = str($html)->after('data-board-columns')->toString();
    expect($board)->toMatch('#data-board-event="'.$cover->id.'".*?data-column-tag="cover" class="rx-tag is-cover text-live"#s')
        ->and($board)->toMatch('#data-board-event="'.$open->id.'".*?data-column-tag="empty" class="rx-tag is-need"#s')
        ->and($html)->not->toContain('text-warn')->not->toContain('bg-warn-tint');
});

it('draws empty and declined spots as blue dashed "+ Add" rows, and the covers box as a flat card', function () {
    [$cover, $coverRole] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night', 'Sound');
    [$declined, $declinedRole] = wbpEvent($this->branch, $this->monday, 2, '19:00', 'Salvation Night', 'Lights');
    wbpEvent($this->branch, $this->monday, 5, '17:30', 'Empowered Night', 'Camera');
    $duty = DutyAssignment::factory()->create(['event_id' => $cover->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $coverRole->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::SwapRequested]);
    DutySwap::create([
        'branch_id' => $this->branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id,
        'claimed_by' => User::factory()->member($this->branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
    ]);
    DutyAssignment::factory()->create(['event_id' => $declined->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $declinedRole->id, 'user_id' => User::factory()->member($this->branch)->create(['name' => 'Dina'])->id, 'status' => DutyStatus::Declined]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    preg_match('#<a href="[^"]*"[^>]*aria-label="Add someone for Lights, [^"]*Dina can&\#039;t make it\."[^>]*class="([^"]*)"#u', $html, $declinedChip);
    preg_match('#<a href="[^"]*"[^>]*aria-label="Add someone for Camera, [^"]*"[^>]*class="([^"]*)"#', $html, $emptyChip);
    expect($declinedChip)->not->toBeEmpty()->and($emptyChip)->not->toBeEmpty();
    expect($declinedChip[1])->toBe('rx-seat is-empty')
        ->and($emptyChip[1])->toBe('rx-seat is-empty');

    expect($html)->toMatch('#<section id="covers"[^>]*class="rx-card rx-covers"#')->not->toMatch('#<section id="covers"[^>]*accent#');
});

it('shows a fill ring per service with a mono count (a cover seat counts as filled, waiting)', function () {
    [$full, $fullRole] = wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night', 'Sound');
    [$open] = wbpEvent($this->branch, $this->monday, 5, '17:30', 'Empowered Night');
    $assignment = DutyAssignment::factory()->create(['event_id' => $full->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $fullRole->id, 'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::SwapRequested]);
    DutySwap::create(['branch_id' => $this->branch->id, 'duty_assignment_id' => $assignment->id, 'offered_by' => $assignment->user_id, 'claimed_by' => User::factory()->member($this->branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now()]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()
        ->assertSee('data-fill-ring', false)
        ->assertSee('1<small>/1</small>', false)->assertSee('0<small>/1</small>', false)
        ->assertSee('aria-label="1 of 1 filled"', false)->assertSee('aria-label="0 of 1 filled"', false)
        ->assertSee('Looking for cover')
        ->assertDontSee('bg-warn-bar', false)
        ->assertSee('Waiting for admin OK')
        ->getContent();

    // The cover card keeps Approve as an outline button; "Send to members" stays the one filled button.
    expect($html)->not->toContain('tone-needs-you');
});

it('keeps the fill bar on own branch only: another branch admin cannot open this board', function () {
    wbpEvent($this->branch, $this->monday, 1, '19:00', 'Revival Night');
    $other = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($other)->get(($this->url)(['branch' => $this->branch->id]))->assertDontSee('Revival Night');
});
