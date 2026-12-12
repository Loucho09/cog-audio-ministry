<?php

use App\Actions\RejectJoinApplication;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\ApplicationNotThisTime;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationsWaiting;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    RateLimiter::clear('join:ack-day');
    RateLimiter::clear('join:notify-day');
    $this->seed(RoleSeeder::class);
});

function emailJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => 'juan@example.com', 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('emails the applicant that their application arrived', function () {
    Notification::fake();

    $this->post('/join', emailJoin())->assertRedirect(route('join.thanks'));

    Notification::assertSentOnDemand(ApplicationReceived::class, function ($n, $channels, AnonymousNotifiable $to) {
        $mail = $n->toMail($to);

        return $to->routes['mail'] === 'juan@example.com' && $mail->subject === 'We got your application';
    });
});

it('does not email anyone for an email that already applied', function () {
    Notification::fake();
    $branch = Branch::factory()->create();
    JoinApplication::factory()->create(['email' => 'juan@example.com', 'branch_id' => $branch->id]);

    $this->post('/join', emailJoin(['branch_id' => $branch->id]))->assertRedirect(route('join.thanks'));

    Notification::assertNotSentTo(new AnonymousNotifiable, ApplicationReceived::class);
    Notification::assertCount(0);
});

it('saves and shows how they heard about us', function () {
    Notification::fake();

    $this->post('/join', emailJoin(['heard_from' => 'friend']))->assertSessionHasNoErrors();
    expect(JoinApplication::sole()->heardFromLabel())->toBe('A friend or family member');

    $this->post('/join', emailJoin(['email' => 'other@example.com', 'heard_from' => 'tiktok-ads']))->assertSessionHasErrors('heard_from');
});

it('sends the kind note only when the reviewer chooses it', function () {
    Notification::fake();
    $admin = User::factory()->superAdmin()->create();
    $quiet = JoinApplication::factory()->create();
    $kind = JoinApplication::factory()->create(['email' => 'kind@example.com']);

    app(RejectJoinApplication::class)->handle($quiet, $admin);
    Notification::assertNothingSent();

    app(RejectJoinApplication::class)->handle($kind, $admin, sendNote: true);
    Notification::assertSentOnDemand(ApplicationNotThisTime::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'kind@example.com');
    expect($kind->fresh()->status)->toBe(JoinApplication::STATUS_REJECTED);
});

it('reminds staff once about an application waiting 3 days', function () {
    Notification::fake();
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    $old = JoinApplication::factory()->create(['branch_id' => $branch->id, 'created_at' => now()->subDays(4)]);
    $new = JoinApplication::factory()->create(['branch_id' => $branch->id, 'created_at' => now()->subDay()]);

    $this->artisan('join:remind-waiting')->assertSuccessful();
    $this->artisan('join:remind-waiting')->assertSuccessful();

    Notification::assertSentToTimes($admin, ApplicationsWaiting::class, 1);
    expect($old->fresh()->reminded_at)->not->toBeNull()
        ->and($new->fresh()->reminded_at)->toBeNull();
});

it('does not remind about reviewed applications', function () {
    Notification::fake();
    $branch = Branch::factory()->create();
    User::factory()->branchAdmin($branch)->create();
    JoinApplication::factory()->rejected()->create(['branch_id' => $branch->id, 'created_at' => now()->subDays(5)]);

    $this->artisan('join:remind-waiting')->assertSuccessful();

    Notification::assertNothingSent();
});
