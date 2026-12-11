<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Services\AnnouncementPins;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->member = User::factory()->member($this->own)->create(['name' => 'Ana Reyes']);
    $this->admin = User::factory()->branchAdmin($this->own)->create();
});

it('pre-fills the recipient on edit and keeps it when only the title changes', function () {
    $this->actingAs($this->admin);
    $note = Announcement::factory()->privateFor($this->member)->create();

    Livewire::test(EditAnnouncement::class, ['record' => $note->getRouteKey()])
        ->assertSchemaStateSet(['recipient_id' => $this->member->id])
        ->fillForm(['title' => 'New title'])
        ->call('save')->assertHasNoFormErrors();

    expect($note->fresh()->title)->toBe('New title')->and($note->fresh()->recipient_id)->toBe($this->member->id);
});

it('keeps the saved recipient on edit after they moved branch or lost the member role', function () {
    $this->actingAs($this->admin);
    $moved = Announcement::factory()->privateFor($this->member)->create();
    $this->member->forceFill(['branch_id' => $this->other->id])->save();
    // A fixed plain name: a random one with an apostrophe (O'Connell) is written differently on the page than assertSee looks for.
    $peer = User::factory()->member($this->own)->create(['name' => 'Ben Cruz']);
    $demoted = Announcement::factory()->privateFor($peer)->create();
    $peer->syncRoles([]);

    foreach ([[$moved, $this->member], [$demoted, $peer]] as [$note, $who]) {
        Livewire::test(EditAnnouncement::class, ['record' => $note->getRouteKey()])
            ->assertSchemaStateSet(['recipient_id' => $who->id])
            ->assertSee($who->name)
            ->fillForm(['title' => 'Still for them'])
            ->call('save')->assertHasNoFormErrors();

        expect($note->fresh()->recipient_id)->toBe($who->id);
    }
});

it('lets the admin delete a private message whose recipient moved branch', function () {
    $this->actingAs($this->admin);
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();
    $this->member->forceFill(['branch_id' => $this->other->id])->save();

    $this->post(route('announcements.unpin', $note))->assertRedirect();
    expect($note->fresh()->is_pinned)->toBeFalse();

    Livewire::test(EditAnnouncement::class, ['record' => $note->getRouteKey()])->callAction('delete');
    expect(Announcement::query()->whereKey($note->id)->exists())->toBeFalse();
});

it('locks the recipient once the post was sent (form and server)', function () {
    $this->actingAs($this->admin);
    $peer = User::factory()->member($this->own)->create();
    $sent = Announcement::factory()->privateFor($this->member)->create(['notified_at' => now()]);
    $shared = Announcement::factory()->create(['branch_id' => $this->own->id, 'notified_at' => now()]);

    Livewire::test(EditAnnouncement::class, ['record' => $sent->getRouteKey()])
        ->assertFormFieldIsDisabled('recipient_id');

    // Changing, clearing or adding a recipient on a sent post is refused on the server.
    foreach ([[$sent, $peer->id], [$sent, null], [$shared, $this->member->id]] as [$note, $to]) {
        expect(fn () => AnnouncementResource::applyRecipient($note->fresh(), $to))->toThrow(ValidationException::class);
    }

    // Unchanged is fine.
    expect(AnnouncementResource::applyRecipient($sent->fresh(), $this->member->id)->recipient_id)->toBe($this->member->id);
    expect($sent->fresh()->recipient_id)->toBe($this->member->id)->and($shared->fresh()->recipient_id)->toBeNull();
});

it('lets a draft change its recipient before it is sent', function () {
    $this->actingAs($this->admin);
    $peer = User::factory()->member($this->own)->create();
    $draft = Announcement::factory()->privateFor($this->member)->draft()->create();

    Livewire::test(EditAnnouncement::class, ['record' => $draft->getRouteKey()])
        ->assertFormFieldIsEnabled('recipient_id')
        ->fillForm(['recipient_id' => $peer->id])
        ->call('save')->assertHasNoFormErrors();

    expect($draft->fresh()->recipient_id)->toBe($peer->id);
});

it('only marks the bell item read when the private message was actually pinned', function () {
    $note = Announcement::factory()->privateFor($this->member)->create(['is_pinned' => false]);
    $this->member->notifyNow(new AnnouncementPosted($note), ['database']);

    app(AnnouncementPins::class)->unpin($this->member, $note);
    expect($this->member->unreadNotifications()->count())->toBe(1);

    $note->forceFill(['is_pinned' => true, 'pinned_at' => now()])->save();
    app(AnnouncementPins::class)->unpin($this->member, $note->fresh());
    expect($this->member->unreadNotifications()->count())->toBe(0);
});
