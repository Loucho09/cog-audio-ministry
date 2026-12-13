<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// Alerts page (accounts Platinum S7): All / Unread pills, Today / Earlier cards, mark all as read, empty states.

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-07 15:00', config('app.timezone')));
    $this->branch = Branch::factory()->create();
});

function inboxNote(User $user, string $message, Carbon $at, bool $read = false): void
{
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\DutyAssigned',
        'data' => ['type' => 'duty_assigned', 'message' => $message, 'url' => route('dashboard')],
        'read_at' => $read ? $at : null,
        'created_at' => $at,
        'updated_at' => $at,
    ]);
}

it('shows tabs, groups rows by Today and Earlier, and posts mark-all-read to the same route', function (string $role) {
    $user = match ($role) {
        'member' => User::factory()->member($this->branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($this->branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };
    inboxNote($user, 'Fresh today note', now()->subHour());
    inboxNote($user, 'Old read note', now()->subDays(3), read: true);

    $html = $this->actingAs($user)->get(route('notifications.index'))->assertOk()
        ->assertSee('data-inbox-tabs', false)
        ->assertSeeInOrder(['Unread', 'All', 'Swaps'])
        ->assertSeeInOrder(['Today', 'Fresh today note', 'Earlier', 'Old read note'])
        ->assertSee('action="'.route('notifications.read-all').'"', false)
        ->assertSee('Mark all as read')
        ->assertSee('class="ov-row ac-note"', false)
        ->assertSee('<span data-unread-total>1</span>', false)
        ->assertDontSee('data-head-number', false)
        ->getContent();

    expect(substr_count($html, 'data-group="today"'))->toBe(1)
        ->and(substr_count($html, 'data-group="earlier"'))->toBe(1)
        ->and($html)->not->toContain('data-empty="unread"');
})->with(['member', 'branch-admin', 'super-admin']);

it('shows the caught-up card and no mark-all button when there are no notifications', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get(route('notifications.index'))->assertOk()
        ->assertSee('data-empty="all"', false)
        ->assertSee("You're all caught up")
        ->assertSee('data-turn-on', false)
        ->assertDontSee('Mark all');
});

it('shows the caught-up card on the Unread tab, with the read history under it, when everything is read', function () {
    $member = User::factory()->member($this->branch)->create();
    inboxNote($member, 'Already seen', now()->subDays(2), read: true);

    $this->actingAs($member)->get(route('notifications.index'))->assertOk()
        ->assertSee('data-empty="unread"', false)
        ->assertSee("You're all caught up")
        ->assertSeeInOrder(['data-empty="unread"', 'Earlier', 'Already seen'], false)
        ->assertDontSee('data-group="today"', false)
        ->assertDontSee('Mark all');
});

it('sends guests to login', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});
