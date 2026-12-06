<?php

use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyRole;

// Security hardening batch 2: a guest can only be given a duty of the event's own branch.
it('refuses a guest duty from another branch', function () {
    [$event] = rosterEvent();
    $foreign = DutyRole::factory()->create(['branch_id' => Branch::factory()->create()->id]);
    $event->dutySlots()->create(['duty_role_id' => $foreign->id, 'quantity' => 1]);

    expect(fn () => svc()->assignGuest($event, $foreign, 'Guest Person'))
        ->toThrow(RosterRuleViolation::class, 'different branch');
});
