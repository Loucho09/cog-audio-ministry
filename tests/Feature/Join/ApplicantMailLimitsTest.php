<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Notifications\ApplicationReceived;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/** QA M5: the "we got your application" mail has its own per-address, per-IP and daily limits, apart from staff mail. */
beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
});

function limitJoin(string $email, array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => $email, 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('mails one address at most once a day, even if its application is removed and it applies again', function () {
    $this->post('/join', limitJoin('Juan@Example.com'))->assertRedirect(route('join.thanks'));
    JoinApplication::query()->delete();
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->post('/join', limitJoin('juan@example.com'))->assertRedirect(route('join.thanks'));

    expect(JoinApplication::count())->toBe(1);
    Notification::assertSentOnDemandTimes(ApplicationReceived::class, 1);
});

it('mails at most 5 applicants a day from one IP, and still saves the 6th', function () {
    foreach (range(1, 6) as $i) {
        RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
        $this->post('/join', limitJoin("person{$i}@example.com"))->assertRedirect(route('join.thanks'));
    }

    expect(JoinApplication::count())->toBe(6);
    Notification::assertSentOnDemandTimes(ApplicationReceived::class, 5);
    Notification::assertNotSentTo(new AnonymousNotifiable, ApplicationReceived::class, fn ($n, $c, $to) => $to->routes['mail'] === 'person6@example.com');
});

it('keeps the staff mail going when the applicant mail is capped', function () {
    config(['ministry.join_ack_daily_limit' => 1]);
    RateLimiter::hit('join:ack-day', 86400);
    $staffBefore = RateLimiter::attempts('join:notify-day');

    $this->post('/join', limitJoin('capped@example.com'))->assertRedirect(route('join.thanks'));

    expect(JoinApplication::count())->toBe(1)
        ->and(RateLimiter::attempts('join:notify-day'))->toBe($staffBefore + 1);
    Notification::assertSentOnDemandTimes(ApplicationReceived::class, 0);
});

it('follows the per-IP setting', function () {
    config(['ministry.join_ack_per_ip' => 2]);

    foreach (range(1, 3) as $i) {
        RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
        $this->post('/join', limitJoin("ip{$i}@example.com"))->assertRedirect(route('join.thanks'));
    }

    Notification::assertSentOnDemandTimes(ApplicationReceived::class, 2);
});
