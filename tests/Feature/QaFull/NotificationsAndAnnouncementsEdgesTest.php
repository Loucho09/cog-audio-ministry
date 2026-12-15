<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyAssigned;
use App\Notifications\DutyDeclined;
use App\Notifications\DutyReminder;
use App\Notifications\DutySwapUpdated;
use App\Notifications\GearReturnReminder;
use App\Notifications\NewJoinApplication;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Trece']);
    $this->member = User::factory()->member($this->branch)->create();
    $this->peer = User::factory()->member($this->branch)->create();
});

it('queues every notification class', function (string $class) {
    expect(is_subclass_of($class, ShouldQueue::class) || in_array(ShouldQueue::class, class_implements($class)))->toBeTrue();
})->with([AnnouncementPosted::class, DutyAccepted::class, DutyAssigned::class, DutyDeclined::class, DutyReminder::class, DutySwapUpdated::class, GearReturnReminder::class, NewJoinApplication::class]);

it('publishes a scheduled post when its time comes, once, and the bell shows exactly one', function () {
    $post = Announcement::factory()->scheduled()->create(['branch_id' => $this->branch->id, 'title' => 'Sunday call time']);

    $this->artisan('announcements:publish-due')->expectsOutput('Announcements dispatched: 0.')->assertSuccessful();
    expect($this->member->notifications()->count())->toBe(0);

    $this->travelTo(now()->addDay()->addMinute());
    $this->artisan('announcements:publish-due')->expectsOutput('Announcements dispatched: 1.')->assertSuccessful();
    $this->artisan('announcements:publish-due')->expectsOutput('Announcements dispatched: 0.')->assertSuccessful();

    expect($this->member->notifications()->count())->toBe(1)
        ->and($this->peer->notifications()->count())->toBe(1)
        ->and($post->fresh()->notified_at)->not->toBeNull();
    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()->assertSee('Sunday call time');
});

it('does not publish a scheduled post that expired before its turn', function () {
    Announcement::factory()->create(['branch_id' => $this->branch->id, 'publish_at' => now()->addHour(), 'expires_at' => now()->addHours(2)]);

    $this->travelTo(now()->addHours(3));
    $this->artisan('announcements:publish-due')->expectsOutput('Announcements dispatched: 0.')->assertSuccessful();
    expect($this->member->notifications()->count())->toBe(0);
});

it('keeps a private message away from everyone but its recipient, with ñ and emoji intact', function () {
    $note = Announcement::factory()->privateFor($this->member)->create([
        'title' => 'Salamat, Kuya Niño 🙏', 'body' => "Pakiusap dumating nang maaga.\nMaraming salamat!",
    ]);
    $this->artisan('announcements:publish-due')->assertSuccessful();

    expect($this->member->notifications()->count())->toBe(1)
        ->and($this->peer->notifications()->count())->toBe(0)
        ->and($this->member->notifications()->first()->data['message'])->toBe('Message for you: Salamat, Kuya Niño 🙏');

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->assertSee('Salamat, Kuya Niño 🙏');
    $this->actingAs($this->peer)->get(route('dashboard'))->assertOk()->assertDontSee('Kuya Niño');
    $this->actingAs($this->peer)->get(route('notifications.index'))->assertOk()->assertDontSee('Kuya Niño');
    $this->actingAs($this->peer)->post(route('notifications.read', $this->member->notifications()->first()->id))->assertNotFound();
    auth()->logout();
    $this->get('/')->assertOk()->assertDontSee('Kuya Niño');
});

it('escapes script and HTML in announcement title and body on the dashboard, bell and index', function () {
    Announcement::factory()->create([
        'branch_id' => $this->branch->id,
        'title' => '<script>alert(1)</script>Title',
        'body' => '<img src=x onerror=alert(2)> body',
    ]);
    $this->artisan('announcements:publish-due')->assertSuccessful();

    foreach (['dashboard', 'notifications.index'] as $route) {
        $html = $this->actingAs($this->member)->get(route($route))->assertOk()->getContent();
        expect($html)->not->toContain('<script>alert(1)')->not->toContain('<img src=x');
    }
});

it('renders the longest allowed title and body without breaking the dashboard', function () {
    Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => Str::repeat('Ñ', 120), 'body' => Str::repeat('Mahabang salita ', 125)]);

    $this->actingAs($this->member)->get(route('member.page', 'announcements'))->assertOk()->assertSee(Str::repeat('Ñ', 120));
});

it('handles odd after values on the live route', function () {
    $this->actingAs($this->member);

    $this->getJson(route('notifications.live', ['after' => '']))->assertOk()->assertJsonPath('items', []);
    $this->getJson('/notifications/live?after[]=x')->assertStatus(422);
    $this->getJson(route('notifications.live', ['after' => (string) Str::uuid()]))->assertOk()->assertJsonPath('items', [])->assertJsonPath('latest', null);
    $this->getJson(route('notifications.live', ['after' => "' OR 1=1 --"]))->assertStatus(422);
});

it('shows a friendly empty notifications page and tolerates read-all with nothing unread', function () {
    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()->assertDontSee('Mark all');
    $this->actingAs($this->member)->post(route('notifications.read-all'))->assertRedirect();
});

it('says the duty time in Asia/Manila in the decline message', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    [$event, $role] = rosterEvent(quantity: 1);
    $event->forceFill(['branch_id' => $this->branch->id, 'starts_at' => '2026-12-12 09:30:00', 'ends_at' => '2026-12-12 11:30:00'])->save();
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $role->id,
        'user_id' => $this->member->id, 'status' => DutyStatus::Assigned,
    ]);

    $data = (new DutyDeclined($duty))->toArray($admin);
    $expected = $event->fresh()->starts_at->copy()->timezone('Asia/Manila')->format('l, F j, Y \a\t g:i A');

    expect($data['message'])->toContain($expected)
        ->and($data['url'])->toContain('branch='.$this->branch->id);
});
