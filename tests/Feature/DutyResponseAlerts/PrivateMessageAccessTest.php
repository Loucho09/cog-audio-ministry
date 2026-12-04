<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function () {
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->member = User::factory()->member($this->own)->create();
    $this->peer = User::factory()->member($this->own)->create();
    $this->note = Announcement::factory()->privateFor($this->member)->create(['title' => 'Private for you']);
    Announcement::factory()->create(['branch_id' => $this->own->id, 'title' => 'Branch news']);
});

it('is visible to its recipient only among members', function () {
    $mine = Announcement::query()->live()->forMember($this->member)->pluck('title')->all();
    $theirs = Announcement::query()->live()->forMember($this->peer)->pluck('title')->all();

    expect($mine)->toContain('Private for you', 'Branch news')
        ->and($theirs)->toContain('Branch news')->not->toContain('Private for you');
});

it('reaches only the recipient (audience)', function () {
    expect($this->note->audience()->pluck('id')->all())->toBe([$this->member->id]);
});

it('never shows on the public site, even if marked public', function () {
    $this->note->forceFill(['is_public' => true])->save();

    expect(Announcement::query()->live()->publicSite()->pluck('id')->all())->not->toContain($this->note->id);
    $this->get('/')->assertOk()->assertDontSee('Private for you');
});

it('does not show on another member\'s dashboard', function () {
    $this->actingAs($this->peer)->get(route('dashboard'))->assertOk()->assertDontSee('Private for you');
});

it('lets admins of the member\'s branch and the super-admin message that member', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $super = User::factory()->superAdmin()->create();

    expect(Gate::forUser($admin)->allows('messageMember', [Announcement::class, $this->member]))->toBeTrue()
        ->and(Gate::forUser($super)->allows('messageMember', [Announcement::class, $this->member]))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $this->note))->toBeTrue();
});

it('denies an admin of another branch, members and guests', function () {
    $otherAdmin = User::factory()->branchAdmin($this->other)->create();

    expect(Gate::forUser($otherAdmin)->allows('messageMember', [Announcement::class, $this->member]))->toBeFalse()
        ->and(Gate::forUser($otherAdmin)->allows('update', $this->note))->toBeFalse()
        ->and(Gate::forUser($this->peer)->allows('messageMember', [Announcement::class, $this->member]))->toBeFalse()
        ->and(Gate::forUser($this->peer)->allows('view', $this->note))->toBeFalse();
});

it('is still managed by the post branch admin when the recipient moved to another branch', function () {
    $admin = User::factory()->branchAdmin($this->own)->create();
    $newBranchAdmin = User::factory()->branchAdmin($this->other)->create();
    $this->member->forceFill(['branch_id' => $this->other->id])->save();
    $note = $this->note->fresh();

    expect(Gate::forUser($admin)->allows('view', $note))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('update', $note))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $note))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('unpin', $note))->toBeTrue()
        ->and(Gate::forUser($newBranchAdmin)->allows('update', $note))->toBeFalse()
        // A new message to that member is now for the other branch's admin.
        ->and(Gate::forUser($admin)->allows('messageMember', [Announcement::class, $this->member->fresh()]))->toBeFalse();
});

it('never mass-assigns recipient_id', function () {
    $a = new Announcement(['title' => 'x', 'body' => 'y', 'recipient_id' => $this->member->id]);

    expect($a->recipient_id)->toBeNull();
});

it('deletes the private message when the member account is deleted', function () {
    $this->member->delete();

    expect(Announcement::query()->whereKey($this->note->id)->exists())->toBeFalse();
});
