<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;

// "18 attacks" test 2026-12-28: login and the join form answered faster or slower for an email that has an account.
// Sleep is faked: work time + sleep must reach the same minimum for a known and an unknown email.
beforeEach(function () {
    Sleep::fake();
    Notification::fake();
    User::factory()->create(['email' => 'member@example.test']);
});

function expectPaddedTo500ms(Closure $request): void
{
    $slept = 0;
    Sleep::whenFakingSleep(function (CarbonInterval $duration) use (&$slept) {
        $slept += $duration->totalMilliseconds;
    });

    $start = microtime(true);
    $request();

    expect($slept)->toBeGreaterThan(0)
        ->and($slept + (microtime(true) - $start) * 1000)->toBeGreaterThanOrEqual(499);
}

it('pads a failed login to the same minimum time', function (string $email) {
    expectPaddedTo500ms(fn () => $this->post(route('login'), ['email' => $email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email'));
})->with(['member@example.test', 'unknown@example.test']);

it('does not slow down a correct login', function () {
    $this->post(route('login'), ['email' => 'member@example.test', 'password' => 'password']);

    $this->assertAuthenticated();
    Sleep::assertNeverSlept();
});

it('pads a join submit to the same minimum time', function (string $email, int $saved) {
    expectPaddedTo500ms(fn () => $this->postJson(route('join.store'), [
        'full_name' => 'Test Person',
        'contact_number' => '09171234567',
        'facebook_url' => 'https://www.facebook.com/juan.test',
        'email' => $email,
        'branch_id' => Branch::factory()->create()->id,
        'roles' => ['sound'],
        'experience' => 'some',
        'special_events' => '1',
        'consent' => '1',
        'website' => '',
    ])->assertCreated());

    expect(JoinApplication::count())->toBe($saved);
})->with([['member@example.test', 0], ['unknown@example.test', 1]]);
