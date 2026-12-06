<?php

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Security audit 2026-12-06, lead 1: the recipient select must never show the name of a user outside the admin's branch.
beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->own = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->own)->create();
    $this->ownMember = User::factory()->member($this->own)->create(['name' => 'Ana Reyes']);
    $this->outsider = User::factory()->member($this->other)->create(['name' => 'Zed Other']);
    $this->otherAdmin = User::factory()->branchAdmin($this->other)->create(['name' => 'Yara Elsewhere']);
});

it('does not show an other-branch member name on create', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->set('data.recipient_id', $this->outsider->id)
        ->assertDontSee('Zed Other')
        ->set('data.recipient_id', $this->otherAdmin->id)
        ->assertDontSee('Yara Elsewhere');
});

it('does not show an other-branch member name on edit', function () {
    $this->actingAs($this->admin);
    $post = Announcement::factory()->create(['branch_id' => $this->own->id]);

    Livewire::test(EditAnnouncement::class, ['record' => $post->getRouteKey()])
        ->set('data.recipient_id', $this->outsider->id)
        ->assertDontSee('Zed Other');
});

it('still shows an own-branch member name', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateAnnouncement::class)
        ->set('data.recipient_id', $this->ownMember->id)
        ->assertSee('Ana Reyes');
});

it('keeps the saved recipient label on edit', function () {
    $this->actingAs($this->admin);
    $post = Announcement::factory()->privateFor($this->ownMember)->create();

    Livewire::test(EditAnnouncement::class, ['record' => $post->getRouteKey()])
        ->assertSee('Ana Reyes');
});
