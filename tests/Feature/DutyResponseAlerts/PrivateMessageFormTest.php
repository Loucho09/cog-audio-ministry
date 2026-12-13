<?php

use App\Enums\DutyStatus;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->member = User::factory()->member($this->own)->create(['name' => 'Ana Reyes']);
    $this->outsider = User::factory()->member($this->other)->create(['name' => 'Ben Cruz']);
    $this->admin = User::factory()->branchAdmin($this->own)->create();
});

function pmForm(array $overrides = []): array
{
    return array_merge(['title' => 'Please see me', 'body' => 'After service, thanks.', 'when' => 'now'], $overrides);
}

it('lets a branch-admin send a pinned private message to an own-branch member', function () {
    Notification::fake();
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pmForm(['recipient_id' => $this->member->id, 'is_pinned' => true]))
        ->call('create')->assertHasNoFormErrors();

    $note = Announcement::query()->where('title', 'Please see me')->firstOrFail();
    expect($note->recipient_id)->toBe($this->member->id)
        ->and($note->branch_id)->toBe($this->own->id)
        ->and($note->is_public)->toBeFalse()
        ->and($note->is_pinned)->toBeTrue();
    Notification::assertSentTo($this->member, AnnouncementPosted::class);
    Notification::assertSentTimes(AnnouncementPosted::class, 1);
});

it('only offers members of the admin\'s own branch', function () {
    $this->actingAs($this->admin);

    expect(AnnouncementResource::recipientOptions(AnnouncementResource::targetBranchId(null)))
        ->toHaveKey($this->member->id)
        ->not->toHaveKey($this->outsider->id)
        ->not->toHaveKey($this->admin->id);
});

it('rejects a member from another branch for a branch-admin', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pmForm(['recipient_id' => $this->outsider->id]))
        ->call('create')
        ->assertHasFormErrors(['recipient_id']);

    expect(Announcement::query()->count())->toBe(0);
});

it('applyRecipient is a 403 for a member outside the admin\'s branch', function () {
    $this->actingAs($this->admin);
    $note = new Announcement(['title' => 'x', 'body' => 'y']);
    $note->branch_id = $this->own->id;

    expect(fn () => AnnouncementResource::applyRecipient($note, $this->outsider->id))->toThrow(AuthorizationException::class);
});

it('gives a validation error when the super-admin picks a member from another branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $note = new Announcement(['title' => 'x', 'body' => 'y']);
    $note->branch_id = $this->own->id;

    expect(fn () => AnnouncementResource::applyRecipient($note, $this->outsider->id))
        ->toThrow(ValidationException::class);
});

it('lets the super-admin message a member in the chosen branch', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pmForm(['branch_id' => $this->other->id, 'recipient_id' => $this->outsider->id]))
        ->call('create')->assertHasNoFormErrors();

    expect(Announcement::query()->firstOrFail()->recipient_id)->toBe($this->outsider->id);
});

it('prefills the member and the duty from the admin home link', function () {
    $this->actingAs($this->admin);
    $event = Event::factory()->create([
        'branch_id' => $this->own->id, 'name' => 'Revival Night',
        'starts_at' => Carbon::parse('2026-12-15 19:00', 'Asia/Manila'), 'ends_at' => Carbon::parse('2026-12-15 21:00', 'Asia/Manila'),
    ]);
    $role = DutyRole::factory()->create(['branch_id' => $this->own->id, 'name' => 'Sound']);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $this->own->id, 'duty_role_id' => $role->id,
        'user_id' => $this->member->id, 'status' => DutyStatus::Assigned,
    ]);

    Livewire::withQueryParams(['recipient' => $this->member->id, 'assignment' => $duty->id])
        ->test(CreateAnnouncement::class)
        ->assertSchemaStateSet([
            'recipient_id' => $this->member->id,
            'is_pinned' => true,
            'title' => 'About your duty: Sound, Tue, Dec 15, 7:00 PM',
            // The editor holds HTML: the prefilled plain text opens as one paragraph.
            'body' => '<p>Hi Ana Reyes, this is about your Sound duty for Revival Night on Tue, Dec 15, 7:00 PM.</p>',
        ]);
});

it('ignores a prefill for a member of another branch', function () {
    $this->actingAs($this->admin);

    Livewire::withQueryParams(['recipient' => $this->outsider->id])
        ->test(CreateAnnouncement::class)
        ->assertSchemaStateSet(['recipient_id' => null]);
});

it('never takes recipient_id by mass assignment on edit, and re-pins when the recipient changes', function () {
    $this->actingAs($this->admin);
    $peer = User::factory()->member($this->own)->create();
    $note = Announcement::factory()->privateFor($this->member)->pinned()->create();

    Livewire::test(EditAnnouncement::class, ['record' => $note->getRouteKey()])
        ->fillForm(['recipient_id' => $peer->id])
        ->call('save')->assertHasNoFormErrors();

    expect($note->fresh()->recipient_id)->toBe($peer->id)->and($note->fresh()->is_pinned)->toBeTrue();
});

it('blocks an admin of another branch from editing the private message', function () {
    $note = Announcement::factory()->privateFor($this->member)->create();
    $this->actingAs(User::factory()->branchAdmin($this->other)->create());

    $this->get(AnnouncementResource::getUrl('edit', ['record' => $note]))->assertNotFound();
});

it('shows who a private message is for in the list', function () {
    $this->actingAs($this->admin);
    $note = Announcement::factory()->privateFor($this->member)->create();

    Livewire::test(ListAnnouncements::class)->assertCanSeeTableRecords([$note])->assertSee('Ana Reyes');
});

it('keeps members and guests out of the form', function () {
    expect($this->actingAs($this->member)->get(AnnouncementResource::getUrl('create'))->status())->toBeIn([302, 403]);
    auth()->logout();
    $this->get(AnnouncementResource::getUrl('create'))->assertRedirect();
});
