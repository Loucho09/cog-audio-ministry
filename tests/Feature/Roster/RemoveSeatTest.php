<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\User;
use App\Notifications\DutyRemoved;
use App\Services\WeekBoard;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/** @return array{0: Event, 1: DutyRole} */
function rsEvent(Branch $branch, CarbonImmutable $start, string $roleName = 'Camera'): array
{
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => 'Revival Night', 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => $roleName]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);

    return [$event, $role];
}

function rsDuty(Event $event, DutyRole $role, ?User $user, DutyStatus $status, bool $told = false): DutyAssignment
{
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $user?->id, 'guest_name' => $user ? null : 'Pastor Guest', 'status' => $status,
    ]);
    $duty->forceFill(['notified_at' => $told ? now() : null])->save();

    return $duty->fresh();
}

beforeEach(function () {
    Notification::fake();
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    [$this->event, $this->role] = rsEvent($this->branch, $this->monday->addDay()->setTime(19, 0));
    $this->carlo = User::factory()->member($this->branch)->create(['name' => 'Carlo']);
    $this->form = ['week' => $this->monday->toDateString()];
    $this->boardUrl = route('roster.board', $this->form);
});

it('removes a member who was not told yet, silently', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Assigned);

    $this->actingAs($this->admin)->delete(route('roster.seats.destroy', $duty), $this->form)
        ->assertRedirect($this->boardUrl)->assertSessionHas('status', 'Carlo removed from Camera.');

    expect(DutyAssignment::find($duty->id))->toBeNull();
    Notification::assertNothingSent();
});

it('tells a member who was already told that they are off', function (DutyStatus $status) {
    $duty = rsDuty($this->event, $this->role, $this->carlo, $status, told: true);

    $this->actingAs($this->admin)->delete(route('roster.seats.destroy', $duty), $this->form)
        ->assertRedirect($this->boardUrl)->assertSessionHas('status', 'Carlo removed from Camera. They were told.');

    expect(DutyAssignment::find($duty->id))->toBeNull();
    Notification::assertSentTo($this->carlo, DutyRemoved::class);
    Notification::assertCount(1);
})->with([DutyStatus::Assigned, DutyStatus::Accepted]);

it('keeps a declined duty as a record and sends nothing', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Declined, told: true);

    expect(fn () => app(WeekBoard::class)->removeSeat($this->admin, $duty))->toThrow(RosterRuleViolation::class)
        ->and(DutyAssignment::find($duty->id))->not->toBeNull();
    Notification::assertNothingSent();
});

it('removes a guest without any message', function () {
    $duty = rsDuty($this->event, $this->role, null, DutyStatus::Accepted);

    $this->actingAs($this->admin)->delete(route('roster.seats.destroy', $duty), $this->form)
        ->assertSessionHas('status', 'Pastor Guest removed from Camera.');

    expect(DutyAssignment::find($duty->id))->toBeNull();
    Notification::assertNothingSent();
});

it('opens the picker on the same seat after Change person', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Accepted);

    $response = $this->actingAs($this->admin)->delete(route('roster.seats.destroy', $duty), $this->form + ['then' => 'change']);

    $response->assertRedirect(route('roster.board', $this->form + ['pick' => $this->event->id.'-'.$this->role->id]).'#picker');
    expect(DutyAssignment::find($duty->id))->toBeNull();

    $this->get(route('roster.board', $this->form + ['pick' => $this->event->id.'-'.$this->role->id]))->assertSee('Who does Camera?');
});

it('refuses once the event has started, with a message and not an error page', function () {
    [$event, $role] = rsEvent($this->branch, CarbonImmutable::now()->subHour(), 'Lights');
    $duty = rsDuty($event, $role, $this->carlo, DutyStatus::Accepted, told: true);

    $this->actingAs($this->admin)->delete(route('roster.seats.destroy', $duty), $this->form + ['then' => 'change'])
        ->assertRedirect($this->boardUrl)->assertSessionHas('error', __('roster.seat.started'));

    expect(fn () => app(WeekBoard::class)->removeSeat($this->admin, $duty))->toThrow(ValidationException::class)
        ->and(DutyAssignment::find($duty->id))->not->toBeNull();
    Notification::assertNothingSent();
});

it('refuses a member', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Accepted);

    $this->actingAs(User::factory()->member($this->branch)->create())->delete(route('roster.seats.destroy', $duty), $this->form)->assertForbidden();
    expect(fn () => app(WeekBoard::class)->removeSeat($this->carlo, $duty))->toThrow(AuthorizationException::class)
        ->and(DutyAssignment::find($duty->id))->not->toBeNull();
});

it('refuses a branch admin of another branch', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Accepted);
    $stranger = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($stranger)->delete(route('roster.seats.destroy', $duty), $this->form)->assertForbidden();
    expect(fn () => app(WeekBoard::class)->removeSeat($stranger, $duty))->toThrow(AuthorizationException::class)
        ->and(DutyAssignment::find($duty->id))->not->toBeNull();
});

it('refuses a guest visitor', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Accepted);

    $this->delete(route('roster.seats.destroy', $duty), $this->form)->assertRedirect(route('login'));
    expect(DutyAssignment::find($duty->id))->not->toBeNull();
});

it('lets the super-admin remove a seat in any branch', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Assigned);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->delete(route('roster.seats.destroy', $duty), $this->form + ['branch' => $this->branch->id])
        ->assertRedirect(route('roster.board', $this->form + ['branch' => $this->branch->id]));

    expect(DutyAssignment::find($duty->id))->toBeNull();
});

it('closes a pending cover request together with the seat', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::SwapRequested, told: true);
    $swap = DutySwap::create(['branch_id' => $this->branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $this->carlo->id, 'status' => SwapStatus::Open]);

    app(WeekBoard::class)->removeSeat($this->admin, $duty);

    expect(DutyAssignment::find($duty->id))->toBeNull()
        ->and(DutySwap::find($swap->id))->toBeNull();
    Notification::assertSentTo($this->carlo, DutyRemoved::class);
});

it('cannot mass assign the told time', function () {
    $duty = rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Assigned);
    $duty->fill(['notified_at' => now()])->save();

    expect($duty->fresh()->notified_at)->toBeNull()->and($duty->fresh()->memberWasTold())->toBeFalse();
});

it('is throttled', function () {
    $middleware = Route::getRoutes()->getByName('roster.seats.destroy')->gatherMiddleware();

    expect($middleware)->toContain('throttle:30,1');
});

it('says the role, the event and the time in the email and the in-app message', function () {
    $start = CarbonImmutable::parse('2027-01-05 19:00', config('app.timezone'));
    $notice = new DutyRemoved('Camera', 'Revival Night', $start, 7);

    $mail = implode(' ', $notice->toMail($this->carlo)->introLines);
    $message = $notice->toArray($this->carlo)['message'];

    expect($mail)->toContain("You're off Camera for Revival Night on Tuesday, January 5, 2027 at 7:00 PM.")
        ->and($message)->toBe("You're off Camera for Revival Night on Tuesday, January 5, 2027 at 7:00 PM. No need to come for this one.")
        ->and($notice->toArray($this->carlo)['type'])->toBe('duty_removed')
        ->and($notice)->toBeInstanceOf(ShouldQueue::class);
});

it('shows filled seats as buttons that open the seat sheet, and none on a started event', function () {
    rsDuty($this->event, $this->role, $this->carlo, DutyStatus::Accepted);
    $html = $this->actingAs($this->admin)->get($this->boardUrl)->assertOk()->getContent();

    expect($html)->toContain('aria-haspopup="dialog" aria-controls="seat"')
        ->and($html)->toContain('data-seat-sheet')
        ->and($html)->toContain('Remove')->and($html)->toContain('Change person');

    [$past, $role] = rsEvent($this->branch, CarbonImmutable::now()->subMinutes(5), 'Lights');
    rsDuty($past, $role, $this->carlo, DutyStatus::Accepted);
    $html = $this->get(route('roster.board', ['week' => $past->starts_at->toDateString()]))->assertOk()->getContent();

    expect($html)->not->toContain('aria-controls="seat"')->and($html)->toContain('data-seat-look="yes"');
});
