<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Support\Carbon;

// Member dashboard: greeting, next duty first, the admin's pinned message, number boxes, same answer forms
// (V14 S4a, Platinum look since accounts S6).

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Nena Reyes']);
    // A Monday early in the month, so "+2 days" stays in this month and this week.
    $this->travelTo(Carbon::parse('2026-12-07 09:00', config('app.timezone')));
});

function v14Duty(User $member, DutyStatus $status, int $inDays, string $name): DutyAssignment
{
    $start = now()->addDays($inDays)->setTime(19, 0);
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => $status,
    ]);
}

/** The HTML of one stat tile, from its data-stat marker to the next tile (or the end of the stats row). */
function v14Tile(string $html, string $key): string
{
    $start = strpos($html, 'data-stat="'.$key.'"');
    expect($start)->not->toBeFalse();

    return substr($html, $start, 1400);
}

it('greets the member by first name with the time of day and today\'s date', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Good morning, Nena')
        ->assertDontSee('Good morning, Nena Reyes')
        ->assertSee('Monday, December 7');

    $this->travelTo(Carbon::parse('2026-12-07 19:30', config('app.timezone')));

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->assertSee('Good evening, Nena');
});

it('puts the next duty first, then the pinned admin card, before the number boxes and the other cards', function () {
    Announcement::factory()->pinned()->create(['branch_id' => $this->branch->id, 'title' => 'Rehearsal moved']);
    Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => 'Plain post']);
    v14Duty($this->member, DutyStatus::Assigned, 2, 'First Night');
    v14Duty($this->member, DutyStatus::Assigned, 3, 'Second Night');

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['Good morning, Nena', 'data-next-duty', 'data-todo-now', 'data-pinned=', 'Rehearsal moved'], false)
        ->assertDontSee('id="week-heading"', false)->assertDontSee('id="announcements-heading"', false)->assertDontSee('data-stat="duties"', false);

    // The numbers and every duty are on My schedule, with this week's duties counted (not listed twice); the other announcements on their own page.
    $this->get(route('member.page', 'duties'))->assertOk()->assertSeeInOrder(['data-stat="duties"', 'id="duties-heading"', 'data-week-count'], false)
        ->assertSee('2 this week')->assertDontSee('id="week-heading"', false);
    $this->get(route('member.page', 'announcements'))->assertOk()->assertSee('Plain post');
});

it('shows the real numbers in the stat tiles and counts only this member\'s duties left this month', function () {
    v14Duty($this->member, DutyStatus::Accepted, 2, 'Salvation Night');
    v14Duty($this->member, DutyStatus::SwapRequested, 4, 'Empowered Night');
    v14Duty($this->member, DutyStatus::Declined, 5, 'Revival Night');
    v14Duty($this->member, DutyStatus::Accepted, 40, 'Next Month Service');
    v14Duty(User::factory()->member(Branch::factory()->create())->create(), DutyStatus::Accepted, 3, 'Other Branch Night');

    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => $this->member->id, 'branch_id' => $this->branch->id, 'returned_at' => null]);

    $html = $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Duties left this month')
        ->assertSee('Waiting for cover')
        ->assertSee('Items borrowed')
        ->assertDontSee('Other Branch Night')
        ->getContent();

    expect(v14Tile($html, 'duties'))->toContain('data-count-up="2"')->toContain('ov-box-number')
        ->and(v14Tile($html, 'cover'))->toContain('data-count-up="1"')
        ->and(v14Tile($html, 'gear'))->toContain('data-count-up="1"');
});

it('shows zero tiles and a plain next-duty empty state for a new member', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('No duty coming up. Your branch admin will assign you.');
    $html = $this->get(route('member.page', 'duties'))->assertOk()->getContent();

    expect(v14Tile($html, 'duties'))->toContain('data-count-up="0"')
        ->and(v14Tile($html, 'cover'))->toContain('data-count-up="0"')
        ->and(v14Tile($html, 'gear'))->toContain('data-count-up="0"');
});

it('shows the next duty with its big date and time and keeps the answer forms on the same routes', function () {
    $duty = v14Duty($this->member, DutyStatus::Assigned, 2, 'Sunday Service');

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Next duty')
        ->assertSee('Wed, Dec 9')
        ->assertSee('7:00 PM')
        ->assertSee('Needs your reply')
        ->assertSee('id="reply-heading"', false)
        ->assertSee('action="'.route('duties.accept', $duty).'" data-submit-guard', false)
        ->assertSee('action="'.route('duties.decline', $duty).'"', false)
        ->getContent();

    // Every answer form still carries the CSRF token.
    expect(substr_count($html, 'action="'.route('duties.accept', $duty).'"'))->toBeGreaterThanOrEqual(1)
        ->and($html)->toContain('name="_token"');
});

it('leaves the phone bottom padding to the layout only and drops the page sidebar grid', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    expect(substr_count($html, 'pb-[calc(7rem+env(safe-area-inset-bottom))]'))->toBe(1)
        ->and($html)->not->toContain('md:grid-cols-[6rem_minmax(0,1fr)]')
        ->and($html)->not->toContain('aria-label="Side navigation"');
});

it('still gives admins the admin layout, not the member cards', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertDontSee('data-next-duty', false);
});

it('sends guests to the login page', function () {
    auth()->logout();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
