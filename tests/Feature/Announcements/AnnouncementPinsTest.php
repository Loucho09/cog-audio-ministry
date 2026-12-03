<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Services\AnnouncementPins;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->pins = app(AnnouncementPins::class);
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
});

it('shows a member the all-branches pin first, then their own, never another branch', function () {
    $ownPin = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $allPin = Announcement::factory()->pinned()->allBranches()->create(['pinned_at' => now()->subDay()]);
    Announcement::factory()->pinned()->create(['branch_id' => $this->other->id]);

    $result = $this->pins->pinnedFor(User::factory()->member($this->own)->create());

    expect($result->pluck('id')->all())->toBe([$allPin->id, $ownPin->id]);
});

it('blocks members from pinning and unpinning', function () {
    $member = User::factory()->member($this->own)->create();
    $a = Announcement::factory()->create(['branch_id' => $this->own->id]);

    expect(fn () => $this->pins->pin($member, $a))->toThrow(AuthorizationException::class);
    expect(fn () => $this->pins->unpin($member, $a))->toThrow(AuthorizationException::class);
});

it('lets a branch-admin pin and unpin their own branch', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $a = Announcement::factory()->create(['branch_id' => $this->own->id]);

    $pinned = $this->pins->pin($admin, $a);
    expect($pinned->is_pinned)->toBeTrue()->and($pinned->pinned_at)->not->toBeNull();

    $unpinned = $this->pins->unpin($admin, $a);
    expect($unpinned->is_pinned)->toBeFalse()->and($unpinned->pinned_at)->toBeNull();
});

it('blocks a branch-admin from other branches and all-branches announcements', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $foreign = Announcement::factory()->create(['branch_id' => $this->other->id]);
    $all = Announcement::factory()->allBranches()->create();

    expect(fn () => $this->pins->pin($admin, $foreign))->toThrow(AuthorizationException::class);
    expect(fn () => $this->pins->pin($admin, $all))->toThrow(AuthorizationException::class);
    expect(fn () => $this->pins->unpin($admin, $foreign))->toThrow(AuthorizationException::class);
});

it('returns own-branch and all-branches pins for a branch-admin', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $ownPin = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $allPin = Announcement::factory()->pinned()->allBranches()->create();
    Announcement::factory()->pinned()->create(['branch_id' => $this->other->id]);

    expect($this->pins->pinnedFor($admin)->pluck('id')->all())->toBe([$allPin->id, $ownPin->id]);
});

it('lets a super-admin pin anywhere and see every pin', function () {
    $super = User::factory()->superAdmin()->create();
    $a = Announcement::factory()->create(['branch_id' => $this->own->id]);
    $all = Announcement::factory()->allBranches()->create();
    $b = Announcement::factory()->create(['branch_id' => $this->other->id]);

    $this->pins->pin($super, $a);
    $this->pins->pin($super, $b);
    $this->pins->pin($super, $all);

    $result = $this->pins->pinnedFor($super);
    expect($result)->toHaveCount(3)
        ->and($result->first()->id)->toBe($all->id)
        ->and($result->pluck('id')->sort()->values()->all())->toBe(collect([$a->id, $b->id, $all->id])->sort()->values()->all());
});

it('returns nothing for guests and redirects /dashboard to login', function () {
    Announcement::factory()->pinned()->allBranches()->create();

    expect($this->pins->pinnedFor(null))->toBeEmpty();
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('unpins the previous pin in the same scope only', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $super = User::factory()->superAdmin()->create();
    $old = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $new = Announcement::factory()->create(['branch_id' => $this->own->id]);
    $otherPin = Announcement::factory()->pinned()->create(['branch_id' => $this->other->id]);
    $allPin = Announcement::factory()->pinned()->allBranches()->create();

    $this->pins->pin($admin, $new);

    expect($old->fresh()->is_pinned)->toBeFalse()
        ->and($old->fresh()->pinned_at)->toBeNull()
        ->and($new->fresh()->is_pinned)->toBeTrue()
        ->and($otherPin->fresh()->is_pinned)->toBeTrue()
        ->and($allPin->fresh()->is_pinned)->toBeTrue();

    $newAll = Announcement::factory()->allBranches()->create();
    $this->pins->pin($super, $newAll);
    expect($allPin->fresh()->is_pinned)->toBeFalse()->and($new->fresh()->is_pinned)->toBeTrue();
});

it('ignores draft, scheduled and expired pins', function () {
    $member = User::factory()->member($this->own)->create();
    Announcement::factory()->pinned()->draft()->create(['branch_id' => $this->own->id]);
    Announcement::factory()->pinned()->scheduled()->create(['branch_id' => $this->own->id]);
    Announcement::factory()->pinned()->expired()->allBranches()->create();

    expect($this->pins->pinnedFor($member))->toBeEmpty();
});

it('refuses to pin a draft or scheduled post and keeps the live pin', function (string $state) {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $live = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $post = Announcement::factory()->{$state}()->create(['branch_id' => $this->own->id]);

    expect(fn () => $this->pins->pin($admin, $post))->toThrow(ValidationException::class);

    expect($live->fresh()->is_pinned)->toBeTrue()->and($post->fresh()->is_pinned)->toBeFalse();
})->with(['draft', 'scheduled']);

it('lets a super-admin move a pin to another branch and unpins the old one there', function () {
    $super = User::factory()->superAdmin()->create();
    $moved = Announcement::factory()->pinned()->create(['branch_id' => $this->own->id]);
    $existing = Announcement::factory()->pinned()->create(['branch_id' => $this->other->id]);

    $moved->update(['branch_id' => $this->other->id]);
    $this->pins->pin($super, $moved->fresh());

    expect($moved->fresh()->is_pinned)->toBeTrue()
        ->and($existing->fresh()->is_pinned)->toBeFalse()
        ->and(Announcement::where('branch_id', $this->own->id)->where('is_pinned', true)->exists())->toBeFalse();
});

it('counts sent and seen for many announcements in one query, plus one audience count for a post never sent', function () {
    $first = Announcement::factory()->create(['branch_id' => $this->own->id, 'publish_at' => now()->subHour()]);
    $second = Announcement::factory()->create(['branch_id' => $this->own->id, 'publish_at' => now()->subHour()]);
    $never = Announcement::factory()->create(['branch_id' => $this->own->id, 'publish_at' => now()->subHour()]);

    $reader = User::factory()->member($this->own)->create();
    $other = User::factory()->member($this->own)->create();
    $reader->notify(new AnnouncementPosted($first));
    $other->notify(new AnnouncementPosted($first));
    $other->notify(new AnnouncementPosted($second));
    $reader->notifications()->update(['read_at' => now()]);

    DB::enableQueryLog();
    $counts = $this->pins->seenByMany(collect([$first, $second, $never]));
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBe(2)
        ->and([$counts[$first->id]->seen, $counts[$first->id]->total])->toBe([1, 2])
        ->and([$counts[$second->id]->seen, $counts[$second->id]->total])->toBe([0, 1])
        ->and([$counts[$never->id]->seen, $counts[$never->id]->total])->toBe([0, 2])
        ->and($this->pins->seenBy($first)->total)->toBe(2)
        ->and($this->pins->seenByMany(collect()))->toBe([]);
});
