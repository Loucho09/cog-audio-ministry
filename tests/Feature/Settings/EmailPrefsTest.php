<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyAssigned;
use App\Notifications\DutyDeclined;
use App\Notifications\DutyReminder;
use App\Notifications\DutySwapUpdated;
use App\Notifications\GearReturnReminder;
use App\Notifications\QueuedResetPassword;
use App\Notifications\WelcomeSetPassword;
use App\Services\AccountSettings;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
});

function prefsMember(array $emails = []): User
{
    $user = User::factory()->member(test()->branch)->create();
    app(AccountSettings::class)->update($user, ['emails' => $emails]);

    return $user->fresh();
}

/** @return array<string, Closure(): object> */
function notificationsByType(): array
{
    return [
        'duty' => fn () => new DutyAssigned(new DutyAssignment),
        'duty (declined, admins)' => fn () => new DutyDeclined(new DutyAssignment),
        'duty (accepted, admins)' => fn () => new DutyAccepted(new DutyAssignment),
        'swaps' => fn () => new DutySwapUpdated(new DutySwap, DutySwapUpdated::APPROVED),
        'reminders' => fn () => new DutyReminder(new DutyAssignment, DutyReminder::DAY_BEFORE),
        'reminders (gear)' => fn () => new GearReturnReminder(new EquipmentLoan),
        'announcements' => fn () => new AnnouncementPosted((new Announcement)->forceFill(['send_email' => true])),
    ];
}

test('email off for one type means in-app only for that type', function (string $label) {
    $type = explode(' ', $label)[0];
    $user = prefsMember([$type => false]);

    foreach (notificationsByType() as $name => $make) {
        $expected = explode(' ', $name)[0] === $type ? ['database'] : ['database', 'mail'];

        expect($make()->via($user))->toBe($expected, "{$name} with {$type} off");
    }
})->with(['duty', 'swaps', 'reminders', 'announcements']);

test('every type on keeps mail and the in-app bell', function () {
    $user = prefsMember();

    foreach (notificationsByType() as $name => $make) {
        expect($make()->via($user))->toBe(['database', 'mail'], $name);
    }
});

test('an announcement without "also email" never emails', function () {
    $user = prefsMember();

    expect((new AnnouncementPosted((new Announcement)->forceFill(['send_email' => false])))->via($user))->toBe(['database']);
});

test('security emails are still sent with every email type off', function () {
    Notification::fake();
    $user = prefsMember(['duty' => false, 'swaps' => false, 'reminders' => false, 'announcements' => false]);
    $user->forceFill(['email_notifications' => false])->save();

    Password::sendResetLink(['email' => $user->email]);
    $user->notify(new WelcomeSetPassword('token'));

    Notification::assertSentTo($user, QueuedResetPassword::class, fn ($n, $channels) => $channels === ['mail']);
    Notification::assertSentTo($user, WelcomeSetPassword::class, fn ($n, $channels) => $channels === ['mail']);
});

test('saving settings with duty emails off stops the duty email end to end', function () {
    Notification::fake();
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->patch('/settings', ['emails' => ['duty' => '0']])->assertSessionHasNoErrors();

    $member->fresh()->notify(new DutyAssigned(DutyAssignment::factory()->create(['user_id' => $member->id])));

    Notification::assertSentTo($member, DutyAssigned::class, fn ($n, $channels) => $channels === ['database']);
});

test('duty emails are written in the recipient language, the bell stays english', function () {
    $member = prefsMember();
    app(AccountSettings::class)->update($member, ['locale' => 'tl']);
    $assignment = DutyAssignment::factory()->create(['user_id' => $member->id]);
    $notification = new DutyAssigned($assignment);

    app()->setLocale($member->fresh()->preferredLocale());
    $mail = $notification->toMail($member);
    $reminder = (new DutyReminder($assignment, DutyReminder::DAY_BEFORE))->toMail($member);

    expect($mail->subject)->toStartWith('Bagong duty:')
        ->and($mail->actionText)->toBe('Buksan ang dashboard ko')
        ->and($reminder->introLines[0])->toContain('bukas')
        ->and($notification->toArray($member)['message'])->toStartWith('You were given');
});
