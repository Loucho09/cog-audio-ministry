<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Services\AnnouncementPins;
use Illuminate\Support\Facades\Bus;

/*
 * Bug fixes 2026-12-04: only the super-admin edits or unpins an all-branches pin (policy, so the panel, the unpin route and
 * the admin home all agree), and a pinned card always reads "Seen by X of Y" (pinning a post nobody was told about sends it).
 * Decision: brain/Decisions/pin-publishes-announcement.md.
 */

beforeEach(function () {
    $this->trece = Branch::factory()->create(['name' => 'Trece']);
    $this->treceAdmin = User::factory()->branchAdmin($this->trece)->create();
    $this->super = User::factory()->superAdmin()->create();
    $this->global = Announcement::factory()->pinned()->allBranches()->create(['title' => 'Global notice']);
    $this->local = Announcement::factory()->pinned()->create(['branch_id' => $this->trece->id, 'title' => 'Trece notice']);
});

it('refuses a branch admin editing or unpinning the all-branches pin', function () {
    // The panel never even finds another scope's post for a branch admin (resource query), so the edit page is 404, not 403.
    expect($this->actingAs($this->treceAdmin)->get(AnnouncementResource::getUrl('edit', ['record' => $this->global]))->status())->toBeIn([403, 404]);
    $this->actingAs($this->treceAdmin)->post(route('announcements.unpin', $this->global))->assertForbidden();

    expect($this->global->fresh()->is_pinned)->toBeTrue();
});

it('lets a branch admin edit and unpin their own branch pin', function () {
    $this->actingAs($this->treceAdmin)->get(AnnouncementResource::getUrl('edit', ['record' => $this->local]))->assertOk();
    $this->actingAs($this->treceAdmin)->post(route('announcements.unpin', $this->local))->assertRedirect();

    expect($this->local->fresh()->is_pinned)->toBeFalse();
});

it('lets the super-admin edit and unpin the all-branches pin', function () {
    $this->actingAs($this->super)->get(AnnouncementResource::getUrl('edit', ['record' => $this->global]))->assertOk();
    $this->actingAs($this->super)->post(route('announcements.unpin', $this->global))->assertRedirect();

    expect($this->global->fresh()->is_pinned)->toBeFalse();
});

it('shows a branch admin the all-branches pin without Edit or Unpin on the admin home', function () {
    $this->local->forceFill(['is_pinned' => false, 'pinned_at' => null])->save();

    $html = $this->actingAs($this->treceAdmin)->get('/admin')->assertOk()->assertSee('Global notice')->getContent();

    expect($html)->not->toContain(route('announcements.unpin', $this->global))
        ->not->toContain(AnnouncementResource::getUrl('edit', ['record' => $this->global]))
        ->not->toContain('data-pin-actions');
});

it('still gives the super-admin Edit and Unpin on the all-branches pin', function () {
    $this->local->forceFill(['is_pinned' => false, 'pinned_at' => null])->save();
    $trece = $this->trece;

    $this->actingAs($this->super)->get('/admin?branch='.$trece->id)->assertOk()
        ->assertSee('data-pin-actions', false)
        ->assertSee(route('announcements.unpin', $this->global), false);
});

it('always reads Seen by X of Y on the pinned card, counting the members it is for when nothing was sent yet', function () {
    User::factory()->member($this->trece)->count(3)->create();

    $this->actingAs($this->treceAdmin)->get('/admin')->assertOk()
        ->assertSee('Seen by 0 of 3')
        ->assertDontSee('Not sent to members yet');
});

it('sends a live post nobody was told about when it is pinned', function () {
    Bus::fake([NotifyAnnouncementRecipients::class]);
    $post = Announcement::factory()->create(['branch_id' => $this->trece->id, 'notified_at' => null]);

    app(AnnouncementPins::class)->pin($this->treceAdmin, $post);

    Bus::assertDispatched(NotifyAnnouncementRecipients::class, fn ($job) => $job->announcementId === $post->id);
});

it('does not send again when the pinned post was already sent', function () {
    Bus::fake([NotifyAnnouncementRecipients::class]);
    $post = Announcement::factory()->create(['branch_id' => $this->trece->id, 'notified_at' => now()]);

    app(AnnouncementPins::class)->pin($this->treceAdmin, $post);

    Bus::assertNotDispatched(NotifyAnnouncementRecipients::class);
});
