<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyDeclined;
use App\Services\AccountSettings;
use Illuminate\Support\Facades\Notification;

/** @return array{0: DutyAssignment, 1: User} duty waiting for a reply, and its member */
function daDuty(): array
{
    [$event, $role] = rosterEvent(quantity: 1);
    $member = rosterMember($event);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $member->id, 'status' => DutyStatus::Assigned,
    ]);

    return [$duty, $member];
}

it('tells own-branch admins and the super-admin when a member accepts', function () {
    [$duty, $member] = daDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();
    $otherAdmin = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $super = User::factory()->superAdmin()->create();
    $bystander = User::factory()->member($duty->event->branch)->create();
    Notification::fake();

    svc()->respond($duty, $member, DutyStatus::Accepted);

    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
    Notification::assertSentTo($admin, DutyAccepted::class, function ($n) use ($admin, $member, $duty) {
        $data = $n->toArray($admin);

        return $data['type'] === 'duty_accepted'
            && $data['message'] === "{$member->name} accepted {$duty->dutyRole->name} for {$duty->event->name}."
            && filled($data['starts_at']);
    });
    Notification::assertSentTo($super, DutyAccepted::class);
    Notification::assertNotSentTo($otherAdmin, DutyAccepted::class);
    Notification::assertNotSentTo($member, DutyAccepted::class);
    Notification::assertNotSentTo($bystander, DutyAccepted::class);
    Notification::assertSentTimes(DutyAccepted::class, 2);
    Notification::assertNotSentTo($admin, DutyDeclined::class);
});

it('still sends DutyDeclined (not DutyAccepted) on "I can\'t"', function () {
    [$duty, $member] = daDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();
    Notification::fake();

    svc()->respond($duty, $member, DutyStatus::Declined);

    Notification::assertSentTo($admin, DutyDeclined::class);
    Notification::assertNotSentTo($admin, DutyAccepted::class);
});

it('emails the admin only when duty emails are on', function () {
    [$duty] = daDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();

    expect((new DutyAccepted($duty))->via($admin))->toBe(['database', 'mail']);

    app(AccountSettings::class)->update($admin, ['emails' => [AccountSettings::EMAIL_DUTY => false]]);
    expect((new DutyAccepted($duty))->via($admin->fresh()))->toBe(['database']);
});

it('builds an email with the member, duty and a week board link', function () {
    [$duty, $member] = daDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();

    $mail = (new DutyAccepted($duty))->toMail($admin);

    expect($mail->subject)->toContain($member->name)
        ->and($mail->actionUrl)->toContain('branch='.$duty->branch_id)
        ->and(implode(' ', $mail->introLines))->toContain('accepted');
});

it('accepting from the dashboard notifies the admin in-app', function () {
    [$duty, $member] = daDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();

    $this->actingAs($member)->post(route('duties.accept', $duty))->assertRedirect();

    expect($admin->notifications()->where('data->type', 'duty_accepted')->count())->toBe(1);
});
