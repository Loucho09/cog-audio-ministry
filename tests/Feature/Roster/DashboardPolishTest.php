<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;

function polishDuty(User $user, array $event = [], array $attrs = []): DutyAssignment
{
    $event = Event::factory()->create(['branch_id' => $user->branch_id] + $event);

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $user->id] + $attrs);
}

it('shows Needs your reply only when a duty is assigned and not started', function () {
    $me = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($me)->get('/dashboard')->assertOk()->assertDontSee('Needs your reply');

    polishDuty($me, ['name' => 'Accepted One'], ['status' => DutyStatus::Accepted]);
    $this->get('/dashboard')->assertOk()->assertDontSee('Needs your reply');

    polishDuty($me, ['name' => 'Waiting One']);
    $this->get('/dashboard')->assertOk()->assertSeeInOrder(['Needs your reply', 'Waiting One']);
    // Every coming duty is listed on My schedule.
    $this->get('/my/duties')->assertOk()->assertSeeInOrder(['My upcoming duties', 'Accepted One']);
});

it('puts declined duties inside a details disclosure at the end', function () {
    $me = User::factory()->member(Branch::factory()->create())->create();
    polishDuty($me, ['name' => 'Turned Down Event'], ['status' => DutyStatus::Declined]);
    polishDuty($me, ['name' => 'Kept Event'], ['status' => DutyStatus::Accepted]);

    $html = $this->actingAs($me)->get('/my/duties')->assertOk()->getContent();

    expect($html)->toMatch('#<details[^>]*>\s*<summary[^>]*>\s*Declined \(1\)#')
        ->and(strpos($html, 'Kept Event'))->toBeLessThan(strpos($html, 'Turned Down Event'));
});

it('caps upcoming duties at five behind a show all disclosure', function () {
    $me = User::factory()->member(Branch::factory()->create())->create();
    foreach (range(1, 7) as $i) {
        polishDuty($me, ['name' => "Cap Event {$i}", 'starts_at' => now()->addDays($i), 'ends_at' => now()->addDays($i)->addHours(2)], ['status' => DutyStatus::Accepted]);
    }

    $this->actingAs($me)->get('/my/duties')->assertOk()->assertSee('Show all (7)');
});

it('shows the real announcements card (not the placeholder) and has one h1', function () {
    $html = $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/my/announcements')->assertOk()
        ->assertSee('Other announcements')
        ->assertDontSee('Coming soon')
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('renders the admin home with one h1, the to-do list before services, and the number boxes as links', function () {
    $branch = Branch::factory()->create();
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $branch->id]);

    $html = $this->actingAs(User::factory()->branchAdmin($branch)->create())
        ->get('/dashboard')->assertOk()->getContent();

    expect(strpos($html, 'data-todo-list'))->toBeLessThan(strpos($html, 'data-services'))
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toMatch('#<a href="[^"]*join-applications" data-box="applications"[^>]*>.*?<span class="sr-only">2</span>.*?<span class="ov-box-label">Applications</span>\s*<span[^>]*>To review</span>.*?</a>#s');
});
