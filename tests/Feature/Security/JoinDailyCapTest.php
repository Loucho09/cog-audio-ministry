<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\NewJoinApplication;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

// Security audit 2026-12-06, lead 2: a site-wide daily cap on join staff emails, so rotating IPs cannot drain
// the mail quota. Only real new applications count, so junk posts can never close the form.
beforeEach(function () {
    RateLimiter::clear('join:notify-day');
    Notification::fake();
    config(['ministry.email' => null, 'ministry.join_daily_limit' => 3]);
    $this->branch = Branch::factory()->create();
    User::factory()->superAdmin()->create();
    User::factory()->branchAdmin($this->branch)->create();
});

function capPayload(Branch $branch, int $i, array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz',
        'roles' => ['sound'],
        'special_events' => '1',
        'experience' => 'some',
        'contact_number' => '09171234567',
        'facebook_url' => 'https://www.facebook.com/juan.test',
        'email' => "applicant{$i}@example.test",
        'branch_id' => $branch->id,
        'consent' => '1',
        'website' => '',
    ], $overrides);
}

function capPost(int $ip, array $payload)
{
    return test()->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$ip}"])->post(route('join.store'), $payload);
}

it('saves every application but emails staff only for the first ones each day', function () {
    foreach (range(1, 4) as $i) {
        capPost($i, capPayload($this->branch, $i))->assertRedirect(route('join.thanks'));
    }

    expect(JoinApplication::count())->toBe(4);
    // 2 staff per application, for the first 3 only.
    Notification::assertSentTimes(NewJoinApplication::class, 6);
});

it('does not use up the cap with invalid posts, bot posts or taken emails', function () {
    User::factory()->create(['email' => 'member@example.test']);

    foreach (range(1, 5) as $i) {
        capPost(10 + $i, capPayload($this->branch, $i, ['consent' => '']))->assertSessionHasErrors('consent');
        capPost(20 + $i, capPayload($this->branch, 100 + $i, ['website' => 'bot']));
        capPost(30 + $i, capPayload($this->branch, $i, ['email' => 'member@example.test']))->assertRedirect(route('join.thanks'));
    }
    Notification::assertNothingSent();

    capPost(99, capPayload($this->branch, 1))->assertRedirect(route('join.thanks'));

    Notification::assertSentTimes(NewJoinApplication::class, 2);
});

it('has a sensible default cap when none is set', function () {
    expect((int) (require base_path('config/ministry.php'))['join_daily_limit'])->toBeGreaterThan(0);
});
