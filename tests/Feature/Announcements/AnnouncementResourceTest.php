<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->trece = Branch::factory()->create();
    $this->silang = Branch::factory()->create();
    $this->treceNews = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $this->silangNews = Announcement::factory()->create(['branch_id' => $this->silang->id]);
    $this->allNews = Announcement::factory()->allBranches()->create();
});

function announcementForm(array $overrides = []): array
{
    return array_merge([
        'title' => 'Sound check moved to 6:30 PM',
        'body' => "Line one\nLine two",
        'when' => 'later',
        'publish_at' => now()->addDay()->format('Y-m-d H:i:s'),
    ], $overrides);
}

it('lists only own-branch announcements for a branch-admin, not all-branch ones', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$this->treceNews])
        ->assertCanNotSeeTableRecords([$this->silangNews, $this->allNews]);
});

it('lists everything for a super-admin and filters by branch and all-branches', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$this->treceNews, $this->silangNews, $this->allNews])
        ->filterTable('branch_id', 'all')
        ->assertCanSeeTableRecords([$this->allNews])
        ->assertCanNotSeeTableRecords([$this->treceNews, $this->silangNews])
        ->filterTable('branch_id', $this->silang->id)
        ->assertCanSeeTableRecords([$this->silangNews])
        ->assertCanNotSeeTableRecords([$this->treceNews, $this->allNews]);
});

it('filters by status and pinned', function () {
    $draft = Announcement::factory()->draft()->create(['branch_id' => $this->trece->id]);
    $scheduled = Announcement::factory()->scheduled()->create(['branch_id' => $this->trece->id]);
    $expired = Announcement::factory()->expired()->create(['branch_id' => $this->trece->id]);
    $pinned = Announcement::factory()->create(['branch_id' => $this->trece->id, 'is_pinned' => true]);
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(ListAnnouncements::class)
        ->filterTable('status', 'draft')->assertCanSeeTableRecords([$draft])->assertCanNotSeeTableRecords([$scheduled, $expired, $this->treceNews])
        ->filterTable('status', 'scheduled')->assertCanSeeTableRecords([$scheduled])->assertCanNotSeeTableRecords([$draft])
        ->filterTable('status', 'expired')->assertCanSeeTableRecords([$expired])->assertCanNotSeeTableRecords([$this->treceNews])
        ->filterTable('status', 'live')->assertCanSeeTableRecords([$this->treceNews, $pinned])->assertCanNotSeeTableRecords([$draft, $scheduled, $expired])
        ->removeTableFilter('status')
        ->filterTable('is_pinned', true)->assertCanSeeTableRecords([$pinned])->assertCanNotSeeTableRecords([$this->treceNews]);
});

it('returns not found for other branch and all-branch edit urls', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    $this->get(AnnouncementResource::getUrl('edit', ['record' => $this->silangNews]))->assertNotFound();
    $this->get(AnnouncementResource::getUrl('edit', ['record' => $this->allNews]))->assertNotFound();
    $this->get(AnnouncementResource::getUrl('edit', ['record' => $this->treceNews]))->assertOk();
});

it('forbids members and guests', function () {
    $this->actingAs(User::factory()->member($this->trece)->create());
    $this->get('/admin/announcements')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');

    auth()->logout();
    $this->get('/admin/announcements')->assertRedirect();
});

it('creates in own branch ignoring a posted branch and sets the author', function () {
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $this->actingAs($admin);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['branch_id' => $this->silang->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    $row = Announcement::where('title', 'Sound check moved to 6:30 PM')->firstOrFail();
    expect($row->branch_id)->toBe($this->trece->id)
        ->and($row->user_id)->toBe($admin->id)
        ->and($row->notified_at)->toBeNull();
});

it('lets a super-admin post to all branches or one branch', function () {
    $super = User::factory()->superAdmin()->create();
    $this->actingAs($super);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'For everyone', 'branch_id' => null]))
        ->call('create')
        ->assertHasNoFormErrors();
    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'For Silang', 'branch_id' => $this->silang->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Announcement::where('title', 'For everyone')->firstOrFail()->branch_id)->toBeNull()
        ->and(Announcement::where('title', 'For Silang')->firstOrFail()->branch_id)->toBe($this->silang->id)
        ->and(Announcement::where('title', 'For Silang')->firstOrFail()->user_id)->toBe($super->id);
});

it('validates title length, body length and required fields', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => str_repeat('a', 121), 'body' => str_repeat('b', 2001)]))
        ->call('create')
        ->assertHasFormErrors(['title' => 'max', 'body' => __('validation.max.string', ['attribute' => 'message', 'max' => 2000])]);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => '', 'body' => '']))
        ->call('create')
        ->assertHasFormErrors(['title' => 'required', 'body' => __('validation.required', ['attribute' => 'message'])]);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => str_repeat('a', 120), 'body' => str_repeat('b', 2000)]))
        ->call('create')
        ->assertHasNoFormErrors();
});

it('requires expires_at after publish_at', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $publish = now()->addDays(2);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm([
            'when' => 'later',
            'publish_at' => $publish->format('Y-m-d H:i:s'),
            'expires_at' => $publish->copy()->subHour()->format('Y-m-d H:i:s'),
        ]))
        ->call('create')
        ->assertHasFormErrors(['expires_at']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm([
            'when' => 'later',
            'publish_at' => $publish->format('Y-m-d H:i:s'),
            'expires_at' => $publish->copy()->addHour()->format('Y-m-d H:i:s'),
        ]))
        ->call('create')
        ->assertHasNoFormErrors();
});

it('edits own announcement and keeps branch and author', function () {
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $this->actingAs($admin);

    Livewire::test(EditAnnouncement::class, ['record' => $this->treceNews->getRouteKey()])
        ->fillForm(['title' => 'Updated title', 'branch_id' => $this->silang->id])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $this->treceNews->fresh();
    expect($fresh->title)->toBe('Updated title')
        ->and($fresh->branch_id)->toBe($this->trece->id)
        ->and($fresh->user_id)->toBeNull();
});

it('lets a branch-admin delete own but not another branch announcement', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(EditAnnouncement::class, ['record' => $this->treceNews->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect(Announcement::find($this->treceNews->id))->toBeNull();

    Livewire::test(EditAnnouncement::class, ['record' => $this->silangNews->getRouteKey()])->assertNotFound();
    expect(Announcement::find($this->silangNews->id))->not->toBeNull();
});

it('hides the branch select from branch-admins and shows it to super-admins', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    Livewire::test(CreateAnnouncement::class)->assertFormFieldIsHidden('branch_id');

    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(CreateAnnouncement::class)->assertFormFieldIsVisible('branch_id');
});

it('maps Post now, Schedule and Save draft to publish_at', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'Now post', 'when' => 'now', 'publish_at' => null]))
        ->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'Later post']))
        ->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'Draft post', 'when' => 'draft', 'publish_at' => now()->addDay()->format('Y-m-d H:i:s')]))
        ->call('create')->assertHasNoFormErrors();

    expect(Announcement::where('title', 'Now post')->firstOrFail()->status())->toBe(Announcement::STATUS_LIVE)
        ->and(Announcement::where('title', 'Later post')->firstOrFail()->status())->toBe(Announcement::STATUS_SCHEDULED)
        ->and(Announcement::where('title', 'Draft post')->firstOrFail()->publish_at)->toBeNull();
});

it('asks for a future time when scheduling', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['publish_at' => null]))
        ->call('create')
        ->assertHasFormErrors(['publish_at' => 'required']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['publish_at' => now()->subHour()->format('Y-m-d H:i:s')]))
        ->call('create')
        ->assertHasFormErrors(['publish_at']);
});

it('opens an edit with the choice matching the saved status', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $draft = Announcement::factory()->create(['branch_id' => $this->trece->id, 'publish_at' => null]);
    $later = Announcement::factory()->create(['branch_id' => $this->trece->id, 'publish_at' => now()->addDay()]);

    Livewire::test(EditAnnouncement::class, ['record' => $draft->getRouteKey()])->assertSchemaStateSet(['when' => 'draft']);
    Livewire::test(EditAnnouncement::class, ['record' => $later->getRouteKey()])->assertSchemaStateSet(['when' => 'later']);
    Livewire::test(EditAnnouncement::class, ['record' => $this->treceNews->getRouteKey()])->assertSchemaStateSet(['when' => 'now']);
});

it('keeps the publish time of a post that is already live when it is edited', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $at = $this->treceNews->publish_at;

    Livewire::test(EditAnnouncement::class, ['record' => $this->treceNews->getRouteKey()])
        ->fillForm(['title' => 'Edited'])
        ->call('save')->assertHasNoFormErrors();

    expect($this->treceNews->fresh()->publish_at->equalTo($at))->toBeTrue();
});

it('shows a live preview with the typed title, branch and choice', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->assertSee('How members will see it')
        ->fillForm(['title' => 'Practice moved', 'body' => 'See you at 6', 'when' => 'draft'])
        ->assertSee('Practice moved')
        ->assertSee('See you at 6')
        ->assertSee($this->trece->name)
        ->assertSee('Draft: nobody sees it yet');
});

it('does not let a branch-admin preview or save into another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(announcementForm(['title' => 'Sneaky', 'branch_id' => $this->silang->id, 'when' => 'now']))
        ->assertDontSee($this->silang->name)
        ->call('create');

    expect(Announcement::where('title', 'Sneaky')->firstOrFail()->branch_id)->toBe($this->trece->id);
});

it('gives each row one Edit button, delete in the menu, and mono dates (restyle v2)', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(ListAnnouncements::class)
        ->assertTableActionVisible('edit', $this->treceNews)
        ->assertTableActionVisible('delete', $this->treceNews)
        ->assertSee('cog-mono', false)
        ->assertSee('cog-filters-off', false);
});

it('shows a friendly empty state with a New announcement button', function () {
    Announcement::query()->delete();
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(ListAnnouncements::class)
        ->assertSee('No announcements yet')
        ->assertSee('New announcement');
});

it('hides the Filters zero chip only while no filter is on', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(ListAnnouncements::class)
        ->assertSee('cog-filters-off', false)
        ->filterTable('status', 'draft')
        ->assertDontSee('cog-filters-off', false);
});
