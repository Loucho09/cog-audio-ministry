<?php

use App\Actions\NotifyStaffOfJoinApplication;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\Service;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use App\Notifications\NewJoinApplication;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;

function staff(string $role, ?Branch $branch): User
{
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create(['branch_id' => $branch?->id]);
    $user->assignRole($role);

    return $user;
}

function submission(Branch $branch, array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz',
        'roles' => ['livestream'],
        'special_events' => '1',
        'experience' => 'none',
        'contact_number' => '09171234567',
        'facebook_url' => 'https://www.facebook.com/juan.test',
        'email' => 'juan@example.com',
        'branch_id' => $branch->id,
        'consent' => '1',
        'website' => '',
    ], $overrides);
}

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    Notification::fake();
    config(['ministry.email' => null]);
    $this->branch = Branch::factory()->create(['name' => 'Branch Alpha']);
    $this->other = Branch::factory()->create();
});

it('queues the notification to own-branch staff and super-admins only', function () {
    $head = staff('branch-admin', $this->branch);
    $admin = staff('branch-admin', $this->branch);
    $super = staff('super-admin', null);
    $otherHead = staff('branch-admin', $this->other);
    $otherAdmin = staff('branch-admin', $this->other);
    $member = staff('member', $this->branch);

    $this->post(route('join.store'), submission($this->branch))->assertRedirect(route('join.thanks'));

    Notification::assertSentTo([$head, $admin, $super], NewJoinApplication::class);
    Notification::assertNotSentTo([$otherHead, $otherAdmin, $member], NewJoinApplication::class);
    Notification::assertSentTimes(NewJoinApplication::class, 3);
});

it('sends one notification to a user with several roles', function () {
    $both = staff('branch-admin', $this->branch);
    Role::findOrCreate('branch-admin', 'web');
    $both->assignRole('branch-admin');
    $both->assignRole(Role::findOrCreate('super-admin', 'web'));

    $this->post(route('join.store'), submission($this->branch));

    Notification::assertSentToTimes($both, NewJoinApplication::class, 1);
});

it('does nothing quietly when there are no staff recipients, and the applicant only gets the receipt', function () {
    $this->post(route('join.store'), submission($this->branch))->assertRedirect(route('join.thanks'));

    Notification::assertSentTimes(NewJoinApplication::class, 0);
    Notification::assertSentOnDemandTimes(ApplicationReceived::class, 1);
    expect(JoinApplication::count())->toBe(1);
});

it('does not notify the applicant', function () {
    staff('branch-admin', $this->branch);
    $applicant = User::factory()->create(['email' => 'juan@example.com']);

    // Existing account blocks the submit; use another email to prove the applicant address is not a recipient.
    $this->post(route('join.store'), submission($this->branch, ['email' => 'new@example.com']));

    Notification::assertNotSentTo($applicant, NewJoinApplication::class);
    Notification::assertSentOnDemandTimes(NewJoinApplication::class, 0);
});

it('sends nothing for honeypot hits or invalid submissions', function () {
    staff('branch-admin', $this->branch);

    $this->post(route('join.store'), submission($this->branch, ['website' => 'http://spam.test']))
        ->assertRedirect(route('join.thanks'));
    $this->post(route('join.store'), submission($this->branch, ['email' => 'nope']))
        ->assertSessionHasErrors('email');

    Notification::assertNothingSent();
    expect(JoinApplication::count())->toBe(0);
});

it('still redirects when queueing fails', function () {
    staff('branch-admin', $this->branch);
    Exceptions::fake();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('queue down'));

    $this->post(route('join.store'), submission($this->branch))->assertRedirect(route('join.thanks'));

    Exceptions::assertReported(RuntimeException::class);

    expect(JoinApplication::count())->toBe(1);
});

it('still notifies the ministry inbox when finding or sending to staff fails', function () {
    config(['ministry.email' => 'inbox@example.test']);
    Exceptions::fake();
    $this->app->bind(NotifyStaffOfJoinApplication::class, fn () => new class extends NotifyStaffOfJoinApplication
    {
        public function recipients(JoinApplication $application): Collection
        {
            throw new RuntimeException('staff lookup failed');
        }
    });

    $this->post(route('join.store'), submission($this->branch))->assertRedirect(route('join.thanks'));

    Exceptions::assertReported(RuntimeException::class);
    Notification::assertSentOnDemandTimes(NewJoinApplication::class, 1);
    expect(JoinApplication::count())->toBe(1);
});

it('is a queued mail notification', function () {
    $app = JoinApplication::factory()->create(['branch_id' => $this->branch->id]);
    $notification = new NewJoinApplication($app);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->via(new User))->toBe(['mail', 'database']);
});

it('renders the mail with escaped applicant details', function () {
    $branch = Branch::factory()->create(['name' => 'Trece <b>Branch</b>']);
    $app = JoinApplication::factory()->create([
        'branch_id' => $branch->id,
        'full_name' => 'Maria <script>alert(1)</script>',
    ]);

    $mail = (new NewJoinApplication($app))->toMail(new User);
    $html = (string) $mail->render();

    expect($mail->subject)->toContain('Trece')
        ->and($html)->toContain('Maria &lt;script&gt;')
        ->and($html)->not->toContain('<script>alert(1)')
        ->and($html)->toContain('Trece &lt;b&gt;Branch')
        ->and($html)->toContain(JoinApplicationResource::getUrl('view', ['record' => $app], panel: 'admin'));
});

it('sends mail and database to recipients and the ministry inbox once', function () {
    config(['ministry.email' => 'inbox@example.test']);
    $head = staff('branch-admin', $this->branch);
    $otherHead = staff('branch-admin', $this->other);

    $this->post(route('join.store'), submission($this->branch))->assertRedirect(route('join.thanks'));

    Notification::assertSentTo($head, NewJoinApplication::class, fn ($n, $channels) => $channels === ['mail', 'database']);
    Notification::assertNotSentTo($otherHead, NewJoinApplication::class);
    Notification::assertSentOnDemandTimes(NewJoinApplication::class, 1);
    Notification::assertSentOnDemand(NewJoinApplication::class, fn ($n, $channels, $notifiable) => $channels === ['mail']
        && $notifiable->routes['mail'] === 'inbox@example.test');
});

it('skips the ministry inbox when it is already a recipient', function () {
    $head = staff('branch-admin', $this->branch);
    config(['ministry.email' => strtoupper($head->email)]);

    $this->post(route('join.store'), submission($this->branch));

    Notification::assertSentOnDemandTimes(NewJoinApplication::class, 0);
    Notification::assertSentToTimes($head, NewJoinApplication::class, 1);
});

it('sends to the ministry inbox even with no staff', function () {
    config(['ministry.email' => 'inbox@example.test']);

    $this->post(route('join.store'), submission($this->branch));

    Notification::assertSentOnDemandTimes(NewJoinApplication::class, 1);
});

it('builds a bell payload like the duty notifications', function () {
    $app = JoinApplication::factory()->create(['branch_id' => $this->branch->id, 'full_name' => 'Ana Reyes']);

    $data = (new NewJoinApplication($app))->toArray(new User);

    expect($data)->toHaveKeys(['type', 'message', 'application_id'])
        ->and($data['type'])->toBe('join_application')
        ->and($data['message'])->toContain('Ana Reyes')->toContain('Branch Alpha');
});

it('includes role, experience, services and an escaped message in the mail', function () {
    $service = Service::factory()->create(['name' => 'Sunday Worship']);
    $app = JoinApplication::factory()->create([
        'branch_id' => $this->branch->id,
        'role' => 'stage',
        'experience' => 'experienced',
        'available_services' => [$service->id],
        'message' => '<script>alert(1)</script>',
    ]);

    $html = (string) (new NewJoinApplication($app))->toMail(new User)->render();

    expect($html)->toContain('Stage / patching')
        ->and($html)->toContain('I have served before')
        ->and($html)->toContain('Sunday Worship')
        ->and($html)->not->toContain('<script>alert(1)')
        ->and($html)->toContain('&lt;script&gt;');
});

it('exposes recipients through the action', function () {
    $head = staff('branch-admin', $this->branch);
    staff('branch-admin', $this->other);
    $app = JoinApplication::factory()->create(['branch_id' => $this->branch->id]);

    expect(app(NotifyStaffOfJoinApplication::class)->recipients($app)->pluck('id')->all())->toBe([$head->id]);
});

it('escapes markdown in names so they cannot form links or bold text', function () {
    $app = JoinApplication::factory()->create([
        'branch_id' => $this->branch->id,
        'full_name' => '[click](http://evil.test) **x**',
    ]);

    $html = (string) (new NewJoinApplication($app))->toMail(new User)->render();

    expect($html)->not->toContain('<a href="http://evil.test"')
        ->and($html)->not->toContain('<strong>')
        ->and($html)->toContain('click');
});

it('does not notify a branch-admin without a branch', function () {
    $orphan = staff('branch-admin', null);

    $this->post(route('join.store'), submission($this->branch));

    Notification::assertNotSentTo($orphan, NewJoinApplication::class);
    Notification::assertSentTimes(NewJoinApplication::class, 0);
});

it('queues a real job end to end and renders with the persisted model', function () {
    Notification::swap(new ChannelManager(app()));
    Queue::fake();
    $head = staff('branch-admin', $this->branch);
    $app = JoinApplication::factory()->create(['branch_id' => $this->branch->id, 'full_name' => 'Ana Reyes']);

    app(NotifyStaffOfJoinApplication::class)->handle($app);

    Queue::assertPushed(SendQueuedNotifications::class);
    $html = (string) (new NewJoinApplication($app->fresh()))->toMail($head)->render();
    expect($html)->toContain('Ana Reyes')->toContain('Branch Alpha');
});
