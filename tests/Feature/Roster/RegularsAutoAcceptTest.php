<?php

use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\Service;
use App\Models\User;
use App\Notifications\DutiesAssigned;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyAssigned;
use App\Notifications\DutyDeclined;
use App\Notifications\DutyReminder;
use App\Services\AdminOverview;
use App\Services\AdminTodo;
use App\Services\DutyReport;
use App\Services\EventGenerator;
use App\Services\RegularVolunteers;
use App\Services\WeekBoard;
use App\Support\FillResult;
use App\Support\LiveNotices;
use App\Support\ReportFilter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/*
| Regulars are accepted automatically (brain/Features/regular-volunteers.md, "Change: regulars are accepted automatically").
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '09:00:00']);
    $this->service->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 2]);
});

/** @return list<Event> the first $weeks Sundays of December 2026, from the 6th */
function autoSundays(Branch $branch, int $weeks): array
{
    $from = CarbonImmutable::parse('2026-12-06', 'Asia/Manila');

    return app(EventGenerator::class)->generate($branch, $from, $from->addWeeks($weeks - 1))->sortBy('starts_at')->values()->all();
}

function makeRegular(bool $tell = false): FillResult
{
    $t = test();

    return app(RegularVolunteers::class)->set($t->admin, $t->member, [['service_id' => $t->service->id, 'duty_role_id' => $t->role->id]], $tell);
}

/** One duty of a regular on Sunday December 6, nobody told yet. */
function autoDuty(): DutyAssignment
{
    [$event] = autoSundays(test()->branch, 1);
    makeRegular();

    return $event->assignments()->sole();
}

function sendWeek(): int
{
    return app(WeekBoard::class)->sendToMembers(test()->admin, test()->branch, WeekBoard::mondayOf('2026-12-06'));
}

test('a regular duty arrives accepted, without an answer, and no admin is told', function () {
    Notification::fake();
    $duty = autoDuty();

    expect($duty->status)->toBe(DutyStatus::Accepted)
        ->and($duty->responded_at)->toBeNull()
        ->and($duty->notified_at)->toBeNull()
        ->and($duty->isAutoAccepted())->toBeTrue()
        ->and($duty->isUnanswered())->toBeTrue();
    Notification::assertNothingSent();

    $byHand = svc()->assign($duty->event, $this->role, User::factory()->member($this->branch)->create(), $this->admin);
    expect($byHand->status)->toBe(DutyStatus::Assigned)->and($byHand->isAutoAccepted())->toBeFalse()
        ->and(DutyAssignment::query()->autoAccepted()->pluck('id')->all())->toBe([$duty->id])
        ->and(DutyAssignment::query()->unanswered()->count())->toBe(2);

    svc()->respond($byHand, $byHand->user, DutyStatus::Accepted);
    $guest = DutyAssignment::factory()->guest()->create(['event_id' => $duty->event_id, 'responded_at' => null]);
    expect($guest->isAutoAccepted())->toBeFalse()->and(DutyAssignment::query()->unanswered()->pluck('id')->all())->toBe([$duty->id]);
});

test('upcoming duties that still wait on the same service and duty are accepted too, the rest is left alone', function () {
    Notification::fake();
    [$waiting, $away, $open] = autoSundays($this->branch, 3);
    $light = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Lights']);
    $waiting->dutySlots()->create(['duty_role_id' => $light->id, 'quantity' => 1]);
    $other = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]);
    $other->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $mine = svc()->assign($waiting, $this->role, $this->member, $this->admin);
    $awayDuty = svc()->assign($away, $this->role, $this->member, $this->admin);
    $otherRole = svc()->assign($waiting, $light, $this->member, $this->admin);
    $otherService = svc()->assign($other, $this->role, $this->member, $this->admin);
    $stranger = svc()->assign($waiting, $this->role, User::factory()->member($this->branch)->create(), $this->admin);
    MemberUnavailability::query()->create(['user_id' => $this->member->id, 'branch_id' => $this->branch->id, 'date' => '2026-12-13', 'part' => 'whole_day']);
    $toldAt = $mine->fresh()->notified_at;
    $this->travel(5)->minutes();

    $result = makeRegular();

    expect($mine->fresh()->isAutoAccepted())->toBeTrue()
        ->and($mine->fresh()->notified_at->equalTo($toldAt))->toBeTrue()
        ->and($open->assignments()->sole()->isAutoAccepted())->toBeTrue()
        ->and([$result->filled, $result->accepted, $result->told])->toBe([1, 1, 0])
        ->and($result->lines())->toContain('1 duty that was waiting for a reply is now accepted.');

    foreach ([$awayDuty, $otherRole, $otherService, $stranger] as $duty) {
        expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
    }

    Notification::assertNotSentTo($this->admin, DutyAccepted::class);
});

test('"I can\'t" tapped just before the fill reaches the duty wins', function () {
    Notification::fake();
    [$event] = autoSundays($this->branch, 1);
    $stale = svc()->assign($event, $this->role, $this->member, $this->admin);
    svc()->respond($stale->fresh(), $this->member, DutyStatus::Declined);

    expect($stale->status)->toBe(DutyStatus::Assigned)
        ->and(svc()->acceptForRegular($stale))->toBeNull()
        ->and($stale->fresh()->status)->toBe(DutyStatus::Declined);
});

test('a started duty is not accepted by the fill', function () {
    Notification::fake();
    [$event] = autoSundays($this->branch, 1);
    $duty = svc()->assign($event, $this->role, $this->member, $this->admin);
    $this->travelTo($event->starts_at->copy()->addMinute());

    expect(svc()->acceptForRegular($duty))->toBeNull()->and($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

test('one message holds the new dates and the ones told earlier with "please reply"', function () {
    Notification::fake();
    [$first] = autoSundays($this->branch, 3);
    $old = svc()->assign($first, $this->role, $this->member, $this->admin);

    $result = makeRegular(tell: true);

    expect([$result->filled, $result->accepted, $result->told])->toBe([2, 1, 1]);
    Notification::assertSentToTimes($this->member, DutiesAssigned::class, 1);
    Notification::assertSentTo($this->member, DutiesAssigned::class, fn (DutiesAssigned $n) => count($n->assignmentIds) === 3 && in_array($old->id, $n->assignmentIds, true));
    Notification::assertNotSentTo($this->admin, DutyAccepted::class);
    expect(sendWeek())->toBe(0);
});

test('a duty that only waited is told with the single-date message', function () {
    Notification::fake();
    [$event] = autoSundays($this->branch, 1);
    svc()->assign($event, $this->role, $this->member, $this->admin, notify: false);

    $result = makeRegular(tell: true);

    expect([$result->filled, $result->accepted, $result->told])->toBe([0, 1, 1])
        ->and($result->lines())->toBe(['1 duty that was waiting for a reply is now accepted.', '1 person was told.'])
        ->and(DutyAssignment::sole()->notified_at)->not->toBeNull();
    Notification::assertSentToTimes($this->member, DutyAssigned::class, 1);
});

test('several dates: the message says they serve, not "accept or decline", in English and Tagalog', function (string $locale, string $title, string $body) {
    $this->member->forceFill(['locale' => $locale])->save();
    autoSundays($this->branch, 2);

    makeRegular(tell: true);

    $notice = $this->member->notifications()->sole();
    $html = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getHtmlBody();
    expect($notice->data['message'])->toStartWith($title)
        ->and(app(LiveNotices::class)->since($this->member, null)['items'][0])
        ->title->toBe($notice->data['message'])
        ->text->toContain('Dec 6, 9:00 AM · Sound')
        ->and($html)->toContain($body, 'Dec 6', 'Dec 13')
        ->not->toContain('accept or decline')->not->toContain('tanggapin o tanggihan');
})->with([
    'English' => ['en', "You're serving on these dates.", "Can't make one?"],
    'Tagalog' => ['tl', 'Magse-serve ka sa mga petsang ito.', 'May petsang hindi ka puwede?'],
]);

test('one date: the message says they serve, in English and Tagalog', function (string $locale, string $title, string $body) {
    $this->member->forceFill(['locale' => $locale])->save();
    autoSundays($this->branch, 1);

    makeRegular(tell: true);

    $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
    expect($this->member->notifications()->sole()->data)
        ->type->toBe('duty_assigned')
        ->message->toStartWith($title)
        ->and($mail->getHtmlBody())->toContain($body)->not->toContain('accept or decline')->not->toContain('tanggapin o tanggihan');
})->with([
    'English' => ['en', "You're serving as Sound for Sunday Service on Sunday, December 6", "Can't make it?"],
    'Tagalog' => ['tl', 'Magse-serve ka bilang Sound sa Sunday Service', 'Hindi ka puwede?'],
]);

test('a duty given by hand keeps the "accept or decline" words', function () {
    [$event] = autoSundays($this->branch, 1);
    svc()->assign($event, $this->role, $this->member, $this->admin);

    expect($this->member->notifications()->sole()->data['message'])->toStartWith('You were given Sound')
        ->and(Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getHtmlBody())->toContain('accept or decline');
});

test('the words follow the duty at the moment the message is sent', function () {
    [$event] = autoSundays($this->branch, 1);
    $duty = svc()->assign($event, $this->role, $this->member, $this->admin, notify: false);
    $queued = new DutyAssigned($duty); // written while it still asked for an answer
    makeRegular();

    expect($queued->toArray($this->member)['message'])->toStartWith("You're serving as Sound");

    swapSvc()->askForCover($duty->fresh(), $this->member); // still nothing to accept
    expect($queued->toArray($this->member)['message'])->toStartWith("You're serving as Sound")
        ->and((new DutiesAssigned([$duty->id]))->toArray($this->member)['message'])->toStartWith("You're serving on this date.");
});

test('"Send to members" tells an untold regular once', function () {
    Notification::fake();
    autoDuty();
    $unsent = fn () => app(WeekBoard::class)->week($this->admin, WeekBoard::mondayOf('2026-12-06'))->unsent;

    expect($unsent())->toBe(1)->and(sendWeek())->toBe(1)->and($unsent())->toBe(0)->and(sendWeek())->toBe(0);
    Notification::assertSentToTimes($this->member, DutyAssigned::class, 1);
});

test('"I can\'t" with a reason tells the admins once, and the fill never gives that date back', function () {
    Notification::fake();
    $duty = autoDuty();
    $page = $this->actingAs($this->member);

    $page->post(route('duties.decline', $duty), ['reason' => 'sick'])->assertRedirect(route('dashboard'))->assertSessionHas('status');
    $page->post(route('duties.decline', $duty), ['reason' => 'sick'])->assertSessionHas('error');

    expect($duty->fresh()->status)->toBe(DutyStatus::Declined)->and($duty->fresh()->responded_at)->not->toBeNull();
    Notification::assertSentToTimes($this->admin, DutyDeclined::class, 1);
    Notification::assertSentTo($this->admin, DutyDeclined::class, fn (DutyDeclined $n) => $n->reason === 'sick');

    $result = app(RegularVolunteers::class)->fill($this->admin, collect([$duty->event]), true);
    expect([$result->filled, $result->accepted])->toBe([0, 0])->and($result->skipped[0]['reason'])->toBe('declined');
});

test('a regular duty cannot be declined by others, after the start, or answered with yes', function () {
    Notification::fake();
    $duty = autoDuty();
    $teammate = User::factory()->member($this->branch)->create();

    foreach ([$teammate, $this->admin, User::factory()->member(Branch::factory()->create())->create()] as $actor) {
        $this->actingAs($actor)->post(route('duties.decline', $duty))->assertForbidden();
    }
    auth()->logout();
    $this->post(route('duties.decline', $duty))->assertRedirect(route('login'));

    expect(fn () => svc()->respond($duty, $this->member, DutyStatus::Accepted))->toThrow(RosterRuleViolation::class, 'You have already responded to this duty.');

    $this->travelTo($duty->event->starts_at->copy()->addMinute());
    $this->actingAs($this->member)->post(route('duties.decline', $duty))->assertSessionHas('error');

    expect($duty->fresh()->isAutoAccepted())->toBeTrue();
    Notification::assertNothingSent();
});

test('a duty accepted by tapping Yes still cannot be declined', function () {
    Notification::fake();
    [$event] = autoSundays($this->branch, 1);
    $duty = svc()->respond(svc()->assign($event, $this->role, $this->member, $this->admin), $this->member, DutyStatus::Accepted);
    makeRegular();

    expect(fn () => svc()->respond($duty, $this->member, DutyStatus::Declined))->toThrow(RosterRuleViolation::class)
        ->and($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});

test('"I can\'t" works again after a cover request was cancelled or rejected, not while it is open', function (string $end) {
    Notification::fake();
    $duty = autoDuty();
    $swap = swapSvc()->askForCover($duty, $this->member, reason: 'travel');

    expect(fn () => svc()->respond($duty, $this->member, DutyStatus::Declined))->toThrow(RosterRuleViolation::class);

    $end === 'cancel' ? swapSvc()->cancel($swap, $this->member) : swapSvc()->reject($swap, $this->admin);

    expect($duty->fresh()->isAutoAccepted())->toBeTrue();
    svc()->respond($duty, $this->member, DutyStatus::Declined);
    expect($duty->fresh()->status)->toBe(DutyStatus::Declined);
})->with(['cancel', 'reject']);

test('a teammate who covers has given a real answer', function () {
    Notification::fake();
    $duty = autoDuty();
    $teammate = User::factory()->member($this->branch)->create();
    $swap = swapSvc()->askForCover($duty, $this->member);
    swapSvc()->claim($swap, $teammate);
    $cover = swapSvc()->approve($swap->fresh(), $this->admin);

    expect($cover->isAutoAccepted())->toBeFalse()->and($duty->fresh()->isUnanswered())->toBeFalse();
});

test('reminders go out without an answer', function () {
    Notification::fake();
    $duty = autoDuty();
    $this->travelTo($duty->event->starts_at->copy()->subHours(20));

    $this->artisan('duty:send-reminders')->assertSuccessful();

    Notification::assertSentToTimes($this->member, DutyReminder::class, 1);
});

test('the report counts it as accepted, and admins see no reply or waiting answer for it', function () {
    Notification::fake();
    $duty = autoDuty();
    sendWeek();

    expect(app(AdminTodo::class)->replies($this->admin))->toBeEmpty()
        ->and(app(AdminOverview::class)->recentActivity($this->admin, $this->branch))->toBeEmpty();
    $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))->assertOk()
        ->assertSee('data-seat-look="yes"', false)->assertSee('Remove or change. Accepted', false)->assertDontSee('Remove or change. Said yes', false);

    $this->travelTo($duty->event->ends_at->copy()->addDay());
    $filter = new ReportFilter(CarbonImmutable::parse('2026-12-01'), CarbonImmutable::parse('2026-12-07'));
    expect(app(DutyReport::class)->totals($this->admin, $filter))->toMatchArray(['total' => 1, 'accepted' => 1, 'no_reply' => 0]);
});

test('the dashboard offers "I can\'t" without "Yes", and nothing is waiting', function () {
    Notification::fake();
    [$first, $second] = autoSundays($this->branch, 2);
    makeRegular();
    [$next, $later] = [$first->assignments()->sole(), $second->assignments()->sole()];

    $html = $this->actingAs($this->member)->get('/dashboard')->assertOk()
        ->assertSee("You're all set for today")
        ->assertDontSee("Yes, I'll serve")->assertDontSee('Needs your reply')->assertDontSee('data-todo-now', false)
        ->assertDontSee(route('duties.accept', $next), false)
        ->getContent();

    $card = str($html)->after('data-duty-card="'.$next->id.'"')->before('</article>')->toString();
    $schedule = $this->get(route('member.page', 'duties'))->assertOk()->getContent();
    $row = str($schedule)->after('data-duty-row="'.$later->id.'"')->before('</section>')->toString();
    expect($card)->toContain(route('duties.decline', $next), route('swaps.ask', $next), 'I can&#039;t')
        ->and($row)->toContain(route('duties.decline', $later), route('swaps.ask', $later), 'I can&#039;t');

    preg_match_all('/\sid="([^"]+)"/', $html, $ids); // the next duty is in the card and in the list
    expect(array_values(array_diff_assoc($ids[1], array_unique($ids[1]))))->toBe([]);

    $swap = swapSvc()->askForCover($next, $this->member);
    $this->get('/dashboard')->assertDontSee(route('duties.decline', $next), false);
    swapSvc()->cancel($swap, $this->member);
    $this->get('/dashboard')->assertSee(route('duties.decline', $next), false);
});

test('a duty accepted by hand keeps "Ask someone to cover" and has no "I can\'t"', function () {
    Notification::fake();
    [$event] = autoSundays($this->branch, 1);
    $duty = svc()->respond(svc()->assign($event, $this->role, $this->member, $this->admin), $this->member, DutyStatus::Accepted);

    $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Ask someone to cover')
        ->assertDontSee(route('duties.decline', $duty), false);
    $this->get('/dashboard')->assertOk()->assertDontSee(route('duties.decline', $duty), false);
});
