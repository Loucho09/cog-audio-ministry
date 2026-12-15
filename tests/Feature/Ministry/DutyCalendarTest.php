<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Support\DutyCalendar;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Dasma']);
    $this->member = User::factory()->member($this->branch)->create();
});

function calendarDuty(User $user, DutyStatus $status, string $event = 'Sunday Service'): DutyAssignment
{
    $start = now()->addDays(3);
    $e = Event::factory()->create(['branch_id' => $user->branch_id, 'name' => $event, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
    $role = DutyRole::query()->firstOrCreate(['branch_id' => $user->branch_id, 'name' => 'Mixer']);

    return DutyAssignment::factory()->create(['event_id' => $e->id, 'duty_role_id' => $role->id, 'user_id' => $user->id, 'status' => $status]);
}

it('serves the member own duties without a login', function () {
    calendarDuty($this->member, DutyStatus::Accepted);
    calendarDuty($this->member, DutyStatus::Declined, 'Declined Night');
    calendarDuty(User::factory()->member($this->branch)->create(), DutyStatus::Accepted, 'Someone Else Night');

    $response = $this->get(DutyCalendar::url($this->member->fresh()))->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/calendar')
        ->and($response->getContent())->toContain('BEGIN:VCALENDAR')
        ->toContain('Audio duty: Mixer · Sunday Service')
        ->not->toContain('Declined Night')
        ->not->toContain('Someone Else Night');
});

it('gives 404 for an unknown token', function () {
    $this->get('/duties/calendar/'.str_repeat('a', 40).'.ics')->assertNotFound();
});

it('stops the old link when the member makes a new one', function () {
    $old = DutyCalendar::url($this->member);

    $this->actingAs($this->member)->post(route('duties.calendar.reset'))->assertRedirect();

    $this->get($old)->assertNotFound();
    $this->get(DutyCalendar::url($this->member->fresh()))->assertOk();
});

it('shows the calendar links on the member home', function () {
    $this->actingAs($this->member)->get(route('member.page', 'duties'))
        ->assertOk()
        ->assertSee('data-duty-calendar', false)
        ->assertSee('webcal://', false)
        ->assertSee('calendar.google.com', false);
});
