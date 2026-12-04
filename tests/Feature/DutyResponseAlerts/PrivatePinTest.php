<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Services\AnnouncementPins;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->pins = app(AnnouncementPins::class);
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->member = User::factory()->member($this->own)->create();
    $this->peer = User::factory()->member($this->own)->create();
    $this->admin = User::factory()->branchAdmin($this->own)->create();
});

it('keeps the branch pin when a private message is pinned, and shows the private one first', function () {
    $branchPin = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id, 'title' => 'Branch pin']);
    $note = Announcement::factory()->privateFor($this->member)->create(['title' => 'For you only']);

    $this->pins->pin($this->admin, $note);

    expect($branchPin->fresh()->is_pinned)->toBeTrue()
        ->and($this->pins->pinnedFor($this->member)->pluck('id')->all())->toBe([$note->id, $branchPin->id])
        ->and($this->pins->pinnedFor($this->peer)->pluck('id')->all())->toBe([$branchPin->id]);
});

it('keeps one private pin per member', function () {
    $first = Announcement::factory()->privateFor($this->member)->create();
    $second = Announcement::factory()->privateFor($this->member)->create();
    $peerNote = Announcement::factory()->privateFor($this->peer)->create();

    $this->pins->pin($this->admin, $first);
    $this->pins->pin($this->admin, $peerNote);
    $this->pins->pin($this->admin, $second);

    expect($first->fresh()->is_pinned)->toBeFalse()
        ->and($second->fresh()->is_pinned)->toBeTrue()
        ->and($peerNote->fresh()->is_pinned)->toBeTrue();
});

it('does not list other members\' private pins for the super-admin or branch-admin', function () {
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();
    $super = User::factory()->superAdmin()->create();

    expect($this->pins->pinnedFor($super)->pluck('id')->all())->not->toContain($note->id)
        ->and($this->pins->pinnedFor($this->admin)->pluck('id')->all())->not->toContain($note->id);
});

it('refuses to pin a private message for a member of another branch (403)', function () {
    $otherAdmin = User::factory()->branchAdmin($this->other)->create();
    $note = Announcement::factory()->privateFor($this->member)->create();

    expect(fn () => $this->pins->pin($otherAdmin, $note))->toThrow(AuthorizationException::class);
});

it('sends the bell and an email to the recipient only when pinned', function () {
    Notification::fake();
    $note = Announcement::factory()->privateFor($this->member)->create(['title' => 'See me after service', 'send_email' => false]);

    $this->pins->pin($this->admin, $note);

    Notification::assertSentTo($this->member, AnnouncementPosted::class, function ($n, array $channels) {
        return $channels === ['database', 'mail']
            && $n->toArray($this->member)['message'] === 'Message for you: See me after service'
            && $n->toMail($this->member)->subject === 'A message for you: See me after service';
    });
    Notification::assertNotSentTo($this->peer, AnnouncementPosted::class);
    Notification::assertNotSentTo($this->admin, AnnouncementPosted::class);
});

it('shows the private message at the top of the member home with "Got it"', function () {
    Announcement::factory()->pinned()->create(['branch_id' => $this->own->id, 'title' => 'Branch pin']);
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create(['title' => 'For you only']);

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['FOR YOU · FROM YOUR ADMIN', 'For you only', 'Branch pin'])
        ->assertSee(route('announcements.unpin', $note), false)
        ->getContent();

    expect($html)->toContain('Got it');

    $this->actingAs($this->peer)->get(route('dashboard'))->assertOk()->assertDontSee('For you only')->assertSee('Branch pin');
});

it('"Got it" unpins the private message and marks it read; the branch pin stays', function () {
    $branchPin = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create(['title' => 'For you only']);
    $this->member->notifyNow(new AnnouncementPosted($note), ['database']);

    $this->actingAs($this->member)->from(route('dashboard'))->post(route('announcements.unpin', $note))
        ->assertRedirect(route('dashboard'))->assertSessionHas('status', 'Got it. The message is off your home page.');

    expect($note->fresh()->is_pinned)->toBeFalse()
        ->and($branchPin->fresh()->is_pinned)->toBeTrue()
        ->and($this->member->unreadNotifications()->count())->toBe(0);
});

it('stops other members from dismissing someone else\'s message or a branch pin', function () {
    $branchPin = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();

    $this->actingAs($this->peer)->post(route('announcements.unpin', $note))->assertForbidden();
    $this->actingAs($this->member)->post(route('announcements.unpin', $branchPin))->assertForbidden();

    expect($note->fresh()->is_pinned)->toBeTrue()->and($branchPin->fresh()->is_pinned)->toBeTrue();
});

it('lets the branch admin unpin the private message', function () {
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();

    $this->actingAs($this->admin)->post(route('announcements.unpin', $note))->assertRedirect();

    expect($note->fresh()->is_pinned)->toBeFalse();
});

it('a guest cannot dismiss anything', function () {
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();

    $this->post(route('announcements.unpin', $note))->assertRedirect(route('login'));
});
