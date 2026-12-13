<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;

// The member phone bottom bar: open-tab pill, Scan label, duty count, own photo on Me, rounded bar.

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Nena Reyes']);
});

function bottomBar($test, ?string $url = null): string
{
    $html = $test->actingAs($test->member)->get($url ?? route('dashboard'))->assertOk()->getContent();
    preg_match('#<nav[^>]*data-member-bottom.*?</nav>#s', $html, $dock);

    return $dock[0];
}

function barDuty(User $member, DutyStatus $status, int $inHours): DutyAssignment
{
    $start = now()->addHours($inHours);
    $event = Event::factory()->create(['branch_id' => $member->branch_id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'status' => $status]);
}

it('labels the round scan button and keeps it a link to the scanner', function () {
    expect(bottomBar($this))->toMatch('#href="'.preg_quote(route('equipment.scanner'), '#').'"[^>]*class="an-plus an-focus"#')
        ->toContain('<span class="an-plus-label" aria-hidden="true">Scan</span>');
});

it('puts each tab icon in a pill, so the open tab can fill it', function () {
    $dock = bottomBar($this);

    expect(substr_count($dock, 'class="an-tab-icon"'))->toBe(4)
        ->and($dock)->toMatch('/data-nav-item="home"\s+aria-current="page"/');
});

it('counts the duties still waiting for a yes or no on Duties', function () {
    barDuty($this->member, DutyStatus::Assigned, 48);
    barDuty($this->member, DutyStatus::Assigned, 72);
    barDuty($this->member, DutyStatus::Accepted, 24);
    barDuty($this->member, DutyStatus::Assigned, -1); // already started
    barDuty(User::factory()->member($this->branch)->create(), DutyStatus::Assigned, 24); // someone else's

    expect(bottomBar($this))->toMatch('#data-nav-item="duties".*?<span data-nav-duty-badge class="an-badge an-badge-alert" aria-hidden="true">2</span>#s')
        ->toContain('(2 duties to answer)');
});

it('shows no duty count when nothing waits for a reply', function () {
    barDuty($this->member, DutyStatus::Accepted, 24);

    expect(bottomBar($this))->not->toContain('data-nav-duty-badge')->not->toContain('to answer)');
});

it('shows initials on Me when there is no photo, and the photo once there is one', function () {
    expect(bottomBar($this))->toMatch('#<span data-nav-me class="an-tab-me">\s*NR</span>#');

    $this->member->forceFill(['avatar_path' => 'avatars/nena.webp'])->save();

    expect(bottomBar($this))->toMatch('#<span data-nav-me class="an-tab-me an-tab-me-photo"><img src="[^"]+" alt=""#');
});

it('keeps Me as the tab that opens the Me page', function () {
    expect(bottomBar($this, route('member.page', 'me')))
        ->toMatch('/data-nav-item="more"\s+aria-current="page"/')->toContain('<span>Me</span>');
});
