<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\AnnouncementSeeder;
use Database\Seeders\BranchSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->trece = Branch::factory()->create();
    $this->silang = Branch::factory()->create();
});

it('live scope excludes drafts, scheduled and expired', function () {
    $live = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $liveExpiring = Announcement::factory()->create(['branch_id' => $this->trece->id, 'expires_at' => now()->addDay()]);
    Announcement::factory()->draft()->create(['branch_id' => $this->trece->id]);
    Announcement::factory()->scheduled()->create(['branch_id' => $this->trece->id]);
    Announcement::factory()->expired()->create(['branch_id' => $this->trece->id]);

    expect(Announcement::live()->pluck('id')->all())->toEqualCanonicalizing([$live->id, $liveExpiring->id]);
});

it('status helper and scope agree', function () {
    $rows = [
        'draft' => Announcement::factory()->draft()->create(),
        'scheduled' => Announcement::factory()->scheduled()->create(),
        'live' => Announcement::factory()->create(),
        'expired' => Announcement::factory()->expired()->create(),
    ];

    foreach ($rows as $status => $row) {
        expect($row->status())->toBe($status)
            ->and(Announcement::withStatus($status)->pluck('id')->all())->toBe([$row->id]);
    }
});

it('forMember returns own branch plus all-branch, never another branch', function () {
    $own = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $all = Announcement::factory()->allBranches()->create();
    Announcement::factory()->create(['branch_id' => $this->silang->id]);
    $member = User::factory()->member($this->trece)->create();

    expect(Announcement::forMember($member)->pluck('id')->all())->toEqualCanonicalizing([$own->id, $all->id]);
});

it('orders pinned first then newest publish date', function () {
    $old = Announcement::factory()->create(['publish_at' => now()->subDays(3)]);
    $new = Announcement::factory()->create(['publish_at' => now()->subHour()]);
    $pinned = Announcement::factory()->create(['publish_at' => now()->subDays(5), 'is_pinned' => true]);

    expect(Announcement::ordered()->pluck('id')->all())->toBe([$pinned->id, $new->id, $old->id]);
});

it('visibleTo gives branch-admins only their branch, not all-branch posts', function () {
    $own = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    Announcement::factory()->create(['branch_id' => $this->silang->id]);
    Announcement::factory()->allBranches()->create();
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $super = User::factory()->superAdmin()->create();

    expect(Announcement::visibleTo($admin)->pluck('id')->all())->toBe([$own->id])
        ->and(Announcement::visibleTo($super)->count())->toBe(3)
        ->and(Announcement::visibleTo(null)->count())->toBe(0);
});

it('lets a branch-admin manage own branch announcements only', function () {
    $admin = User::factory()->branchAdmin($this->trece)->create();
    $own = Announcement::factory()->create(['branch_id' => $this->trece->id]);
    $other = Announcement::factory()->create(['branch_id' => $this->silang->id]);
    $all = Announcement::factory()->allBranches()->create();

    expect(Gate::forUser($admin)->allows('viewAny', Announcement::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Announcement::class))->toBeTrue();

    foreach (['view', 'update', 'delete'] as $ability) {
        expect(Gate::forUser($admin)->allows($ability, $own))->toBeTrue()
            ->and(Gate::forUser($admin)->denies($ability, $other))->toBeTrue()
            ->and(Gate::forUser($admin)->denies($ability, $all))->toBeTrue();
    }
});

it('denies members and lets super-admin do everything', function () {
    $member = User::factory()->member($this->trece)->create();
    $super = User::factory()->superAdmin()->create();
    $all = Announcement::factory()->allBranches()->create();

    expect(Gate::forUser($member)->denies('viewAny', Announcement::class))->toBeTrue()
        ->and(Gate::forUser($member)->denies('create', Announcement::class))->toBeTrue()
        ->and(Gate::forUser($member)->denies('view', $all))->toBeTrue()
        ->and(Gate::forUser($super)->allows('update', $all))->toBeTrue()
        ->and(Gate::forUser($super)->allows('delete', $all))->toBeTrue();
});

it('does not mass assign user_id or notified_at', function () {
    $user = User::factory()->create();
    $a = new Announcement([
        'branch_id' => $this->trece->id, 'title' => 'T', 'body' => 'B',
        'user_id' => $user->id, 'notified_at' => now(),
    ]);

    expect($a->user_id)->toBeNull()->and($a->notified_at)->toBeNull();
});

it('seeds a working demo set', function () {
    $this->seed([BranchSeeder::class, RoleSeeder::class, DemoUserSeeder::class, AnnouncementSeeder::class]);

    $statuses = Announcement::all()->map->status()->unique()->sort()->values()->all();

    expect($statuses)->toBe(['draft', 'expired', 'live', 'scheduled'])
        ->and(Announcement::whereNull('branch_id')->exists())->toBeTrue()
        ->and(Announcement::where('is_pinned', true)->exists())->toBeTrue()
        ->and(Announcement::where('is_public', true)->exists())->toBeTrue();
});
