<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\DutyAssigned;
use App\Notifications\NewJoinApplication;
use Illuminate\Notifications\AnonymousNotifiable;

// Security hardening batch 2: queued notifications re-check, at send time, that they still apply.

// ---- DutyAssigned ----

it('sends DutyAssigned while the member still holds the duty', function (DutyStatus $status) {
    $duty = reportDuty(Branch::factory()->create(), $status);

    expect((new DutyAssigned($duty))->shouldSend($duty->user, 'mail'))->toBeTrue();
})->with([DutyStatus::Assigned, DutyStatus::Accepted]);

it('skips DutyAssigned once the duty was removed', function () {
    $duty = reportDuty(Branch::factory()->create(), DutyStatus::Assigned);
    $member = $duty->user;
    $notification = new DutyAssigned($duty);
    $duty->delete();

    expect($notification->shouldSend($member, 'mail'))->toBeFalse();
});

it('skips DutyAssigned once the duty went to someone else', function () {
    $duty = reportDuty(Branch::factory()->create(), DutyStatus::Assigned);
    $member = $duty->user;
    $notification = new DutyAssigned($duty);
    $duty->forceFill(['user_id' => User::factory()->member($duty->event->branch)->create()->id])->save();

    expect($notification->shouldSend($member, 'database'))->toBeFalse();
});

it('skips DutyAssigned once the duty was declined or swapped away', function (DutyStatus $status) {
    $duty = reportDuty(Branch::factory()->create(), DutyStatus::Assigned);
    $notification = new DutyAssigned($duty);
    $duty->forceFill(['status' => $status])->save();

    expect($notification->shouldSend($duty->user, 'mail'))->toBeFalse();
})->with([DutyStatus::Declined, DutyStatus::Swapped]);

// ---- NewJoinApplication ----

it('sends NewJoinApplication to the branch admin, the super-admin and the inbox', function () {
    $application = JoinApplication::factory()->create();
    $notification = new NewJoinApplication($application);

    expect($notification->shouldSend(User::factory()->branchAdmin($application->branch)->create(), 'mail'))->toBeTrue()
        ->and($notification->shouldSend(User::factory()->superAdmin()->create(), 'mail'))->toBeTrue()
        ->and($notification->shouldSend((new AnonymousNotifiable)->route('mail', 'inbox@example.test'), 'mail'))->toBeTrue();
});

it('skips NewJoinApplication for an admin who was demoted or moved since', function () {
    $application = JoinApplication::factory()->create();
    $notification = new NewJoinApplication($application);

    $member = User::factory()->member($application->branch)->create();
    $demoted = User::factory()->branchAdmin($application->branch)->create();
    $demoted->syncRoles(['member']);

    $moved = User::factory()->branchAdmin($application->branch)->create();
    $moved->forceFill(['branch_id' => Branch::factory()->create()->id])->save();

    expect($notification->shouldSend($demoted, 'mail'))->toBeFalse()
        ->and($notification->shouldSend($moved, 'database'))->toBeFalse()
        ->and($notification->shouldSend($member, 'mail'))->toBeFalse();
});

// ---- AnnouncementPosted ----

it('sends AnnouncementPosted to a member in its audience', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();

    expect((new AnnouncementPosted(Announcement::factory()->create(['branch_id' => $branch->id])))->shouldSend($member, 'mail'))->toBeTrue();
});

it('skips AnnouncementPosted for a member who moved branch since', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $notification = new AnnouncementPosted(Announcement::factory()->create(['branch_id' => $branch->id]));
    $member->forceFill(['branch_id' => Branch::factory()->create()->id])->save();

    expect($notification->shouldSend($member, 'mail'))->toBeFalse();
});

it('skips AnnouncementPosted once it is no longer live', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $announcement = Announcement::factory()->create(['branch_id' => $branch->id]);
    $notification = new AnnouncementPosted($announcement);
    $announcement->forceFill(['expires_at' => now()->subMinute()])->save();

    expect($notification->shouldSend($member, 'mail'))->toBeFalse();
});
