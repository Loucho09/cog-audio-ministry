<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;

// The member refresh from the owner's mockup (Dec 13, 2026): shortcut tiles, "Services this week" on Home, date-block duty cards with
// tabs on My schedule, the caught-up card on Alerts, and the loading and error states (built, not used by a page yet).

function refreshDuty(User $member, DutyStatus $status, int $inDays, string $name): DutyAssignment
{
    $start = now()->addDays($inDays)->setTime(19, 0);
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => $status,
    ]);
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Trece Martires']);
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Juan Dela Cruz']);
    $this->travelTo(Carbon::parse('2026-12-07 15:00', config('app.timezone'))); // a Monday afternoon
});

it('shows the three shortcut icons on Home (Report, Invite, Swap duty), each opening a real page', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Good afternoon, Juan')
        ->getContent();

    expect($html)->toContain('data-tile="report"')->toContain('data-tile="invite"')->toContain('data-tile="swap"')
        ->not->toContain('data-tile="gear"')->not->toContain('data-tile="rota"')->not->toContain('data-tile="team"')
        ->toContain('href="'.e(route('problem-report.create', ['from' => '/dashboard'])).'"')
        ->toContain('href="'.route('member.page', 'invite').'"')
        ->toContain('href="'.route('member.page', 'duties').'#duties-heading"');

    // The places that left the row are still in the menu on the "Me" page.
    $this->get(route('member.page', 'me'))->assertOk()
        ->assertSee('href="'.route('equipment.scanner').'"', false)
        ->assertSee('href="'.route('member.page', 'branch').'"', false)
        ->assertSee('href="'.route('member.page', 'duties').'"', false);
});

it('answers a duty from its card on My schedule and filters the cards with tabs', function () {
    $duty = refreshDuty($this->member, DutyStatus::Assigned, 2, 'Wednesday Prayer Meeting');
    refreshDuty($this->member, DutyStatus::Accepted, 20, 'Christmas Service');

    $html = $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Upcoming · 2')->assertSee('This week · 1')
        ->assertSeeInOrder(['Needs your reply', 'Wednesday Prayer Meeting', 'Confirmed', 'Christmas Service'])
        ->getContent();

    expect($html)->toContain('data-duty-tabs')->toContain('class="mh-dateblock"')
        ->toContain('action="'.route('duties.accept', $duty).'"')
        ->toContain('action="'.route('duties.decline', $duty).'"');
});

it('shows the caught-up card on Alerts with a way to turn on phone messages', function () {
    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()
        ->assertSee("You're all caught up")
        ->assertSee('href="'.route('settings.edit').'#phone"', false)
        ->assertSee('href="'.route('member.page', 'duties').'"', false);
});

it('renders the loading and error states with no made-up data', function () {
    $error = Blade::render('<x-load-error what="your duties" />');
    $skeleton = Blade::render('<x-skeleton-duties />');

    expect($error)->toContain('Couldn&#039;t load your duties')->toContain('data-retry')->toContain('Contact audio head')
        ->and($skeleton)->toContain('data-skeleton="duties"')->not->toContain('Dec');
});
