<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
});

function expectOneLiveStack(string $html): void
{
    expect(substr_count($html, 'data-live-notices'))->toBe(1)
        ->and(substr_count($html, "Alpine.store('notices', {"))->toBe(1)
        ->and(liveConfig($html))->toContain('/notifications/live');
}

/** The x-data config of the toast stack (JSON inside @js; backslash escapes removed). */
function liveConfig(string $html): string
{
    preg_match('/x-data="liveNotices\((.*?)\)"/s', $html, $match);

    return str_replace('\\', '', $match[1] ?? '');
}

it('is on the member dashboard', function () {
    $member = User::factory()->member($this->branch)->create();

    expectOneLiveStack($this->actingAs($member)->get(route('dashboard'))->assertOk()->getContent());
});

it('is on the /admin home, once, even with the bell in the header', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

    expectOneLiveStack($html);
    expect($html)->toContain('Notifications, 0 unread');
});

it('is on the week board', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    expectOneLiveStack($this->actingAs($admin)->get(route('roster.board'))->assertOk()->getContent());
});

it('is on every Filament page (a resource list)', function () {
    $super = User::factory()->superAdmin()->create();

    expectOneLiveStack($this->actingAs($super)->get(AnnouncementResource::getUrl('index'))->assertOk()->getContent());
});

it('seeds the page with the newest known notification so old ones never pop up', function () {
    $member = User::factory()->member($this->branch)->create();
    $note = $member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\DutyAssigned',
        'data' => ['type' => 'duty_assigned', 'message' => 'You are on audio.'],
    ]);

    $other = $member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\DutyAssigned',
        'data' => ['type' => 'duty_assigned', 'message' => 'Older one.'],
    ]);
    $other->forceFill(['created_at' => now()->subDay()])->save();

    $config = liveConfig($this->actingAs($member)->get(route('dashboard'))->getContent());

    expect($config)->toContain($note->id)->not->toContain($other->id);
});

it('is never shown to visitors', function () {
    $this->get('/')->assertOk()->assertDontSee('data-live-notices', false)->assertDontSee("Alpine.store('notices'", false);
    $this->get('/admin/login')->assertOk()->assertDontSee('data-live-notices', false);
});

it('ships the idle stop, the 10s visibility gap, destroy and the see-all link', function () {
    $member = User::factory()->member($this->branch)->create();

    $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('var IDLE_MS = 15 * 60 * 1000;')
        ->toContain('var MIN_GAP = 10000;')
        ->toContain('destroy: function ()')
        ->and(liveConfig($html))->toContain('/notificationsu0022')->toContain('More new notifications came in.');
});

it('guards Escape on open popups only, not on every aria-expanded (Filament sidebar groups)', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $html = $this->actingAs($member)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain("querySelector('[aria-expanded=true]')")
        ->and($html)->toContain('aria-haspopup');
});
