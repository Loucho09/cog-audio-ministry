<?php

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Jobs\SendAnnouncementChunk;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->trece = Branch::factory()->create();
    $this->silang = Branch::factory()->create();
    $this->treceMember = User::factory()->member($this->trece)->create();
    $this->silangMember = User::factory()->member($this->silang)->create();
});

function runNotify(Announcement $a): int
{
    return (new NotifyAnnouncementRecipients($a->id))->handle();
}

it('notifies only members of the target branch and marks notified_at', function () {
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id, 'user_id' => $admin->id]);

    expect(runNotify($a))->toBe(1);

    Notification::assertSentTo($this->treceMember, AnnouncementPosted::class);
    Notification::assertNotSentTo($this->silangMember, AnnouncementPosted::class);
    Notification::assertNotSentTo($admin, AnnouncementPosted::class);
    expect($a->fresh()->notified_at)->not->toBeNull();
});

it('notifies every branch for an all-branch post but never the author or admins', function () {
    $super = User::factory()->superAdmin()->create();
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $a = Announcement::factory()->allBranches()->create(['user_id' => $super->id]);

    expect(runNotify($a))->toBe(2);

    Notification::assertSentTo([$this->treceMember, $this->silangMember], AnnouncementPosted::class);
    Notification::assertNotSentTo([$super, $admin], AnnouncementPosted::class);
});

it('notifies once only, even when dispatched twice', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id]);

    expect(runNotify($a))->toBe(1)
        ->and(runNotify($a))->toBe(0);

    Notification::assertSentToTimes($this->treceMember, AnnouncementPosted::class, 1);
});

it('does not renotify after an edit', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    runNotify($a);

    $a->fill(['title' => 'Edited'])->save();
    runNotify($a);

    Notification::assertSentToTimes($this->treceMember, AnnouncementPosted::class, 1);
});

it('does not notify drafts, scheduled or expired posts', function () {
    foreach (['draft', 'scheduled', 'expired'] as $state) {
        $a = Announcement::factory()->{$state}()->create(['branch_id' => $this->trece->id]);
        expect(runNotify($a))->toBe(0)
            ->and($a->fresh()->notified_at)->toBeNull();
    }

    Notification::assertNothingSent();
});

it('sends mail only when the post asks for it and the member has email on', function () {
    $emailOff = User::factory()->member($this->trece)->create(['email_notifications' => false]);
    $plain = Announcement::factory()->create(['branch_id' => $this->trece->id, 'send_email' => false]);
    $emailed = Announcement::factory()->create(['branch_id' => $this->trece->id, 'send_email' => true]);

    runNotify($plain);
    Notification::assertSentTo($this->treceMember, AnnouncementPosted::class, fn ($n, $channels) => $channels === ['database']);

    Notification::fake();
    runNotify($emailed);
    Notification::assertSentTo($this->treceMember, AnnouncementPosted::class, fn ($n, $channels) => $channels === ['database', 'mail']);
    Notification::assertSentTo($emailOff, AnnouncementPosted::class, fn ($n, $channels) => $channels === ['database']);
});

it('builds the bell payload with the exact message and dashboard url', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id, 'title' => 'Sound check']);

    $data = (new AnnouncementPosted($a))->toArray($this->treceMember);

    expect($data)->toBe([
        'type' => 'announcement',
        'announcement_id' => $a->id,
        'title' => 'Sound check',
        'url' => route('dashboard'),
        'message' => 'New announcement: Sound check',
    ]);
});

it('escapes Markdown in mail so admin text never becomes a link', function () {
    $a = Announcement::factory()->create([
        'branch_id' => $this->trece->id,
        'send_email' => true,
        'title' => '[Click](http://evil.test/t)',
        'body' => "Visit [here](http://evil.test/b) now\n![img](http://evil.test/i.png)\n<http://evil.test/auto>",
    ]);

    $html = (string) (new AnnouncementPosted($a))->toMail($this->treceMember)->render();

    expect($html)->not->toContain('href="http://evil.test')
        ->and($html)->not->toContain('src="http://evil.test')
        ->and($html)->toContain('[Click]')
        ->and($html)->toContain('Visit [here]');
});

it('queues chunk jobs that together cover every recipient exactly once', function () {
    $members = User::factory()->member($this->trece)->count(4)->create()->push($this->treceMember);
    $author = User::factory()->branchAdmin($this->trece)->create();
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id, 'user_id' => $author->id]);
    Queue::fake();
    NotifyAnnouncementRecipients::$chunkSize = 2;

    try {
        expect((new NotifyAnnouncementRecipients($a->id))->handle())->toBe(5);
    } finally {
        NotifyAnnouncementRecipients::$chunkSize = 200;
    }

    $ids = [];
    Queue::assertPushed(SendAnnouncementChunk::class, 3);
    Queue::assertPushed(SendAnnouncementChunk::class, function ($job) use (&$ids, $a) {
        $ids = array_merge($ids, $job->userIds);

        return $job->announcementId === $a->id && count($job->userIds) <= 2;
    });
    expect($ids)->toEqualCanonicalizing($members->pluck('id')->all())
        ->and($ids)->not->toContain($author->id)
        ->and($ids)->not->toContain($this->silangMember->id);
});

it('does not queue chunks twice for a double dispatch and sets tries and timeout', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    Queue::fake();

    (new NotifyAnnouncementRecipients($a->id))->handle();
    (new NotifyAnnouncementRecipients($a->id))->handle();

    Queue::assertPushed(SendAnnouncementChunk::class, 1);
    expect((new NotifyAnnouncementRecipients($a->id))->tries)->toBe(1)
        ->and((new NotifyAnnouncementRecipients($a->id))->timeout)->toBeGreaterThan(0)
        ->and((new SendAnnouncementChunk($a->id, []))->tries)->toBe(1)
        ->and((new SendAnnouncementChunk($a->id, []))->timeout)->toBeGreaterThan(0);
});

it('logs the post and chunk when a chunk job fails', function () {
    Log::spy();

    (new SendAnnouncementChunk(7, [1, 2]))->failed(new RuntimeException('boom'));

    Log::shouldHaveReceived('error')->withArgs(fn ($msg, $ctx) => $ctx['announcement_id'] === 7 && $ctx['user_ids'] === [1, 2]);
});

it('keeps a branch-admin branch on edit even if the form is tampered', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $own = Announcement::factory()->create(['branch_id' => $this->trece->id]);

    Livewire::test(EditAnnouncement::class, ['record' => $own->getRouteKey()])
        ->set('data.branch_id', $this->silang->id)
        ->call('save');
    Livewire::test(EditAnnouncement::class, ['record' => $own->getRouteKey()])
        ->fillForm(['branch_id' => null, 'title' => 'Tampered'])
        ->call('save');

    expect($own->fresh()->branch_id)->toBe($this->trece->id)
        ->and($own->fresh()->title)->toBe('Tampered');
});

it('is live exactly at publish_at and not live exactly at expires_at, in the app timezone', function () {
    $tz = config('app.timezone');
    $a = Announcement::factory()->create([
        'branch_id' => $this->trece->id,
        'publish_at' => Carbon::parse('2026-12-01 09:00:00', $tz),
        'expires_at' => Carbon::parse('2026-12-01 10:00:00', $tz),
    ]);

    Carbon::setTestNow(Carbon::parse('2026-12-01 08:59:59', $tz));
    expect(Announcement::live()->count())->toBe(0)->and($a->fresh()->status())->toBe('scheduled');

    Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00', $tz));
    expect(Announcement::live()->count())->toBe(1)->and($a->fresh()->status())->toBe('live');

    Carbon::setTestNow(Carbon::parse('2026-12-01 09:59:59', $tz));
    expect(Announcement::live()->count())->toBe(1);

    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', $tz));
    expect(Announcement::live()->count())->toBe(0)->and($a->fresh()->status())->toBe('expired');

    Carbon::setTestNow();
});

it('shows a user with no branch only all-branch posts', function () {
    $all = Announcement::factory()->allBranches()->create();
    Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $noBranch = User::factory()->create(['branch_id' => null]);

    expect(Announcement::forMember($noBranch)->pluck('id')->all())->toBe([$all->id]);
});

it('renders a script title escaped in the bell dropdown', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id, 'title' => '<script>alert(1)</script>', 'body' => '<script>alert(2)</script>']);
    $this->treceMember->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => AnnouncementPosted::class,
        'data' => (new AnnouncementPosted($a))->toArray($this->treceMember),
    ]);

    $this->actingAs($this->treceMember)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<script>alert(2)</script>', false)
        ->assertSee('New announcement: &lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('skips sending when the post was deleted or expired before delivery', function () {
    $a = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $notification = new AnnouncementPosted($a);

    expect($notification->shouldSend($this->treceMember, 'database'))->toBeTrue();

    $a->update(['expires_at' => now()->subMinute()]);
    expect($notification->shouldSend($this->treceMember, 'database'))->toBeFalse();
});

it('publish-due command notifies due posts once and skips others', function () {
    $due = Announcement::factory()->create(['branch_id' => $this->trece->id, 'publish_at' => now()->subMinutes(2)]);
    $future = Announcement::factory()->scheduled()->create(['branch_id' => $this->trece->id]);
    $draft = Announcement::factory()->draft()->create(['branch_id' => $this->trece->id]);
    $done = Announcement::factory()->create(['branch_id' => $this->trece->id, 'notified_at' => now()->subHour()]);

    $this->artisan('announcements:publish-due')->assertSuccessful();
    $this->artisan('announcements:publish-due')->assertSuccessful();

    Notification::assertSentToTimes($this->treceMember, AnnouncementPosted::class, 1);
    expect($due->fresh()->notified_at)->not->toBeNull()
        ->and($future->fresh()->notified_at)->toBeNull()
        ->and($draft->fresh()->notified_at)->toBeNull()
        ->and($done->fresh()->notified_at->lt(now()->subMinutes(30)))->toBeTrue();
});

it('publish-due picks up a scheduled post once its time passes', function () {
    $a = Announcement::factory()->scheduled()->create(['branch_id' => $this->trece->id]);

    $this->artisan('announcements:publish-due')->assertSuccessful();
    Notification::assertNothingSent();

    $this->travel(2)->days();
    $this->artisan('announcements:publish-due')->assertSuccessful();

    Notification::assertSentTo($this->treceMember, AnnouncementPosted::class);
    expect($a->fresh()->notified_at)->not->toBeNull();
});

it('is scheduled every five minutes without overlapping', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command, 'announcements:publish-due'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('notifies right after saving a live post from the admin form', function () {
    Filament::setCurrentPanel('admin');
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $this->actingAs($admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Live now', 'body' => 'Hello', 'when' => 'now'])
        ->call('create')
        ->assertHasNoFormErrors();

    Notification::assertSentTo($this->treceMember, AnnouncementPosted::class);
    Notification::assertNotSentTo($this->silangMember, AnnouncementPosted::class);
    expect(Announcement::where('title', 'Live now')->firstOrFail()->notified_at)->not->toBeNull();
});

it('does not notify when saving a draft or scheduled post, and later edits to live notify once', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Later', 'body' => 'Hello', 'when' => 'later', 'publish_at' => now()->addDay()->format('Y-m-d H:i:s')])
        ->call('create')
        ->assertHasNoFormErrors();
    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Draft', 'body' => 'Hello', 'when' => 'draft'])
        ->call('create')
        ->assertHasNoFormErrors();

    Notification::assertNothingSent();

    $draft = Announcement::where('title', 'Draft')->firstOrFail();
    Livewire::test(EditAnnouncement::class, ['record' => $draft->getRouteKey()])
        ->fillForm(['when' => 'now'])
        ->call('save')
        ->assertHasNoFormErrors();
    Livewire::test(EditAnnouncement::class, ['record' => $draft->getRouteKey()])
        ->fillForm(['title' => 'Draft edited'])
        ->call('save');

    Notification::assertSentToTimes($this->treceMember, AnnouncementPosted::class, 1);
});

it('cannot be mass assigned notified_at through the admin form', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Later', 'body' => 'Hello', 'when' => 'later', 'publish_at' => now()->addDay()->format('Y-m-d H:i:s'), 'notified_at' => now()->format('Y-m-d H:i:s')])
        ->call('create');

    expect(Announcement::where('title', 'Later')->firstOrFail()->notified_at)->toBeNull();
});

it('does not notify again when a notified live post goes to draft and is posted again', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Round trip', 'body' => 'Hello', 'when' => 'now'])
        ->call('create');
    $row = Announcement::where('title', 'Round trip')->firstOrFail();

    Livewire::test(EditAnnouncement::class, ['record' => $row->getRouteKey()])
        ->fillForm(['when' => 'draft'])->call('save');
    Livewire::test(EditAnnouncement::class, ['record' => $row->getRouteKey()])
        ->fillForm(['when' => 'now'])->call('save');

    Notification::assertSentToTimes($this->treceMember, AnnouncementPosted::class, 1);
});
