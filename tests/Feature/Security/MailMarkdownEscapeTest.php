<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\User;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyDeclined;
use App\Notifications\DutySwapUpdated;

// Security audit 2026-12-06, lead 3: names in duty emails cannot become links or formatting.
const MD_PAYLOAD = '[Verify your account](https://attacker.example/x) Doe';

/** @return array{0: DutyAssignment, 1: User} a duty for a member with the payload name, and an admin of that branch */
function mdDuty(): array
{
    [$event, $role] = rosterEvent(quantity: 1);
    $member = rosterMember($event);
    $member->forceFill(['name' => MD_PAYLOAD])->save();
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $member->id, 'status' => DutyStatus::Assigned,
    ]);

    return [$duty, User::factory()->branchAdmin($event->branch)->create()];
}

function expectNoInjectedLink(string $html): void
{
    expect($html)->not->toContain('href="https://attacker.example/x"')
        ->and($html)->toContain('Verify your account')
        ->and($html)->toContain('https://attacker.example/x');
}

it('escapes the member name in the accepted email', function () {
    [$duty, $admin] = mdDuty();

    expectNoInjectedLink((string) (new DutyAccepted($duty))->toMail($admin)->render());
});

it('escapes the member name in the declined email', function () {
    [$duty, $admin] = mdDuty();

    expectNoInjectedLink((string) (new DutyDeclined($duty))->toMail($admin)->render());
});

it('escapes the claimer name in the swap claimed email', function () {
    [$duty, $admin] = mdDuty();
    $offerer = User::factory()->member($duty->event->branch)->create();
    $duty->update(['user_id' => $offerer->id]);
    $claimer = User::factory()->member($duty->event->branch)->create();
    $claimer->forceFill(['name' => MD_PAYLOAD])->save();
    $swap = DutySwap::create([
        'branch_id' => $duty->branch_id, 'duty_assignment_id' => $duty->id, 'offered_by' => $offerer->id,
        'claimed_by' => $claimer->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
    ]);

    expectNoInjectedLink((string) (new DutySwapUpdated($swap, DutySwapUpdated::CLAIMED))->toMail($admin)->render());
    expectNoInjectedLink((string) (new DutySwapUpdated($swap, DutySwapUpdated::CLAIMED))->toMail($offerer)->render());
});

it('keeps the in-app (bell) message as plain text without escapes', function () {
    [$duty, $admin] = mdDuty();

    expect((new DutyAccepted($duty))->toArray($admin)['message'])->toStartWith(MD_PAYLOAD.' accepted');
});

it('does not turn strikethrough, bare links or angle brackets in a name into formatting', function () {
    [$duty, $admin] = mdDuty();
    $duty->user->forceFill(['name' => '~~Gone~~ https://evil <b>Bold</b> Doe'])->save();

    $html = (string) (new DutyAccepted($duty->fresh()))->toMail($admin)->render();

    expect($html)->not->toContain('<del>')
        ->and($html)->not->toContain('<s>')
        ->and($html)->not->toContain('href="https://evil"')
        ->and($html)->not->toContain('<b>Bold</b>')
        ->and($html)->toContain('~~Gone~~')
        ->and($html)->toContain('https://evil')
        ->and($html)->toContain('&lt;b&gt;Bold&lt;/b&gt;')
        ->and($html)->not->toContain('&amp;lt;');
});
