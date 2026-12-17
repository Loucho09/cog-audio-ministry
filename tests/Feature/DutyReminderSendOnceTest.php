<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;
use App\Notifications\DutyReminder;
use Carbon\Carbon;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\DatabaseNotification;

// Real channels on the sync queue (no Notification::fake), so the database notice is really saved.

function sendOnceDuty(int $hoursAhead = 20): DutyAssignment
{
    $start = now()->addHours($hoursAhead);
    $event = Event::factory()->create(['starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
    $member = User::factory()->member($event->branch)->create();

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);
}

function remindersFor(DutyAssignment $a): int
{
    return DatabaseNotification::query()
        ->where('notifiable_id', $a->user_id)
        ->where('data->assignment_id', $a->id)
        ->count();
}

function mailChannelFails(): void
{
    app(ChannelManager::class)->extend('mail', fn () => new class
    {
        public function send($notifiable, $notification): void
        {
            throw new RuntimeException('smtp down');
        }
    });
}

beforeEach(fn () => Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00')));
afterEach(fn () => Carbon::setTestNow());

test('a mail failure after the database notice is saved does not send the reminder twice', function () {
    $a = sendOnceDuty();
    mailChannelFails();

    $this->artisan('duty:send-reminders')->assertFailed();

    expect(remindersFor($a))->toBe(1)
        ->and($a->fresh()->reminded_day_at)->not->toBeNull();

    $this->artisan('duty:send-reminders')->assertSuccessful();

    expect(remindersFor($a))->toBe(1);
});

test('a failure before anything is saved releases the claim and the next run sends once', function () {
    $a = sendOnceDuty();
    $dispatcher = Mockery::mock(NotificationDispatcher::class);
    $dispatcher->shouldReceive('send')->andThrow(new RuntimeException('queue down'));
    app()->instance(NotificationDispatcher::class, $dispatcher);

    $this->artisan('duty:send-reminders')->assertFailed();

    expect(remindersFor($a))->toBe(0)
        ->and($a->fresh()->reminded_day_at)->toBeNull();

    app()->forgetInstance(NotificationDispatcher::class);
    app()->alias(ChannelManager::class, NotificationDispatcher::class); // instance() dropped the alias
    $this->artisan('duty:send-reminders')->assertSuccessful();
    $this->artisan('duty:send-reminders')->assertSuccessful();

    expect(remindersFor($a))->toBe(1);
});

test('a released claim whose notice is already in Alerts is not sent again', function () {
    $a = sendOnceDuty();
    $this->artisan('duty:send-reminders')->assertSuccessful();
    DutyAssignment::query()->whereKey($a->id)->update(['reminded_day_at' => null]);

    $this->artisan('duty:send-reminders')->assertSuccessful();

    expect(remindersFor($a))->toBe(1)
        ->and($a->fresh()->reminded_day_at)->not->toBeNull();
});

test('a normal run sends once and a second run sends nothing more', function () {
    $a = sendOnceDuty();

    $this->artisan('duty:send-reminders')->assertSuccessful();
    $this->artisan('duty:send-reminders')->assertSuccessful();

    expect(remindersFor($a))->toBe(1);
});

test('a moved event still gets a fresh reminder for its new time', function () {
    $a = sendOnceDuty();
    $this->artisan('duty:send-reminders')->assertSuccessful();

    $a->event->update(['starts_at' => now()->addHours(21), 'ends_at' => now()->addHours(23)]);
    DutyAssignment::query()->whereKey($a->id)->update(['reminded_day_at' => null, 'reminded_soon_at' => null]);
    $this->artisan('duty:send-reminders')->assertSuccessful();

    expect(remindersFor($a))->toBe(2);
});

test('the reminder id is stable for the same duty, member, kind and start', function () {
    $a = sendOnceDuty();

    expect((new DutyReminder($a, DutyReminder::DAY_BEFORE))->id)
        ->toBe((new DutyReminder($a->fresh(), DutyReminder::DAY_BEFORE))->id)
        ->not->toBe((new DutyReminder($a, DutyReminder::SOON))->id);
});
