<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function liveNote(User $user, string $message = 'You are on audio.', array $data = [], bool $read = false, ?string $at = null): DatabaseNotification
{
    $note = $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\DutyAssigned',
        'data' => array_merge(['type' => 'duty_assigned', 'message' => $message], $data),
        'read_at' => $read ? now() : null,
    ]);

    if ($at) {
        $note->forceFill(['created_at' => $at])->save();
    }

    return $note;
}

beforeEach(function () {
    $this->branch = Branch::factory()->create();
});

it('returns 401 json for guests and redirects a browser visit to login', function () {
    $this->getJson(route('notifications.live'))->assertUnauthorized();
    $this->get(route('notifications.live'))->assertRedirect(route('login'));
});

it('works for member, branch-admin and super-admin with the same shape', function (string $role) {
    $user = match ($role) {
        'member' => User::factory()->member($this->branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($this->branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };
    $note = liveNote($user);

    $this->actingAs($user)->getJson(route('notifications.live'))
        ->assertOk()
        ->assertExactJson([
            'unread' => 1,
            'latest' => $note->id,
            'more' => false,
            'items' => [[
                'id' => $note->id,
                'title' => 'You are on audio.',
                'text' => '',
                'url' => route('notifications.read', $note->id, absolute: false),
                'sent' => $note->created_at->timezone(config('app.timezone'))->toIso8601String(),
            ]],
        ]);
})->with(['member', 'branch-admin', 'super-admin']);

it('never returns another user\'s notifications, even when their id is passed as after', function () {
    $me = User::factory()->member($this->branch)->create();
    $other = User::factory()->member(Branch::factory()->create())->create();
    $theirs = liveNote($other, 'Secret for someone else', at: now()->subMinutes(5)->toDateTimeString());
    liveNote($other, 'Newer secret');

    $this->actingAs($me)->getJson(route('notifications.live'))
        ->assertOk()->assertJson(['unread' => 0, 'latest' => null, 'items' => []]);

    $this->actingAs($me)->getJson(route('notifications.live', ['after' => $theirs->id]))
        ->assertOk()->assertJsonPath('items', [])->assertDontSee('secret');
});

it('returns only notifications newer than after, newest first, including same-second ones', function () {
    $user = User::factory()->member($this->branch)->create();
    $old = liveNote($user, 'Old one', at: now()->subHour()->toDateTimeString());
    $anchor = liveNote($user, 'Known one', at: now()->subMinutes(10)->toDateTimeString());
    $sameSecond = liveNote($user, 'Same second', at: $anchor->created_at->toDateTimeString());
    $new = liveNote($user, 'Brand new', ['starts_at' => now()->addDay()->setTime(17, 30)->toIso8601String()]);

    $response = $this->actingAs($user)->getJson(route('notifications.live', ['after' => $anchor->id]))->assertOk();

    $ids = collect($response->json('items'))->pluck('id');
    expect($ids->first())->toBe($new->id)
        ->and($ids->all())->toContain($sameSecond->id)
        ->not->toContain($anchor->id)
        ->not->toContain($old->id)
        ->and($response->json('items.0.text'))->toStartWith('Duty: ')
        ->and($response->json('latest'))->toBe($new->id);
});

it('counts unread correctly and caps items at five', function () {
    $user = User::factory()->member($this->branch)->create();
    liveNote($user, read: true);
    foreach (range(1, 7) as $i) {
        liveNote($user, "Note $i");
    }

    $this->actingAs($user)->getJson(route('notifications.live'))
        ->assertOk()->assertJsonPath('unread', 7)->assertJsonCount(5, 'items')->assertJsonPath('more', true);
});

it('rejects an after value that is not a uuid', function () {
    $user = User::factory()->member($this->branch)->create();

    $this->actingAs($user)->getJson(route('notifications.live', ['after' => '1 OR 1=1']))
        ->assertUnprocessable()->assertJsonValidationErrors('after');
});

it('rate limits each user', function () {
    $user = User::factory()->member($this->branch)->create();

    foreach (range(1, 12) as $i) {
        $this->actingAs($user)->getJson(route('notifications.live'))->assertOk();
    }

    $this->actingAs($user)->getJson(route('notifications.live'))->assertTooManyRequests();
    // Another user has their own budget.
    $this->actingAs(User::factory()->member($this->branch)->create())->getJson(route('notifications.live'))->assertOk();
});

it('shows the join application role as the second line', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    liveNote($admin, 'New join application', ['type' => 'join_application', 'role' => 'Camera']);

    $this->actingAs($admin)->getJson(route('notifications.live'))
        ->assertJsonPath('items.0.text', 'Wants to serve in: Camera');
});

it('sets more only when there were more new notifications than one check returns', function () {
    $user = User::factory()->member($this->branch)->create();
    $anchor = liveNote($user, 'Known', at: now()->subHour()->toDateTimeString());
    foreach (range(1, 5) as $i) {
        liveNote($user, "New $i");
    }

    $this->actingAs($user)->getJson(route('notifications.live', ['after' => $anchor->id]))
        ->assertOk()->assertJsonCount(5, 'items')->assertJsonPath('more', false);

    liveNote($user, 'New 6');

    $this->actingAs($user)->getJson(route('notifications.live', ['after' => $anchor->id]))
        ->assertOk()->assertJsonCount(5, 'items')->assertJsonPath('more', true);
});

it('keeps latest on the known notification when nothing is new, and resyncs it for an unknown one', function () {
    $user = User::factory()->member($this->branch)->create();
    $old = liveNote($user, 'Old', at: now()->subHour()->toDateTimeString());
    $newest = liveNote($user, 'Newest');

    $this->actingAs($user)->getJson(route('notifications.live', ['after' => $newest->id]))
        ->assertOk()->assertJson(['latest' => $newest->id, 'items' => [], 'more' => false]);

    $this->actingAs($user)->getJson(route('notifications.live', ['after' => (string) Str::uuid()]))
        ->assertOk()->assertJson(['latest' => $newest->id, 'items' => [], 'more' => false]);

    expect($old->id)->not->toBe($newest->id);
});

it('uses three notification queries for a normal check', function () {
    $user = User::factory()->member($this->branch)->create();
    $anchor = liveNote($user, 'Known', at: now()->subMinute()->toDateTimeString());
    liveNote($user, 'New');
    $this->actingAs($user);

    DB::enableQueryLog();
    $this->getJson(route('notifications.live', ['after' => $anchor->id]))->assertOk();
    $count = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'notifications'))->count();
    DB::disableQueryLog();

    expect($count)->toBe(3);
});
