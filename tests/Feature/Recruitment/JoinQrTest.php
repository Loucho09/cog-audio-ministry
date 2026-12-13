<?php

use App\Filament\Resources\JoinApplications\Pages\ListJoinApplications;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Support\QrLabel;
use App\Support\Referral;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
});

it('prints a join poster with the gear sticker QR look', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create())
        ->get(route('join.poster'))
        ->assertOk()
        ->assertSee('data-join-poster', false)
        ->assertSee('Scan to apply')
        ->assertSee(route('join.create'))
        ->assertSee('stroke-linecap="round"', false);
});

it('keeps the poster for admins only', function () {
    $this->get(route('join.poster'))->assertRedirect();
    $this->actingAs(User::factory()->member($this->branch)->create())->get(route('join.poster'))->assertForbidden();
});

it('links the poster from join applications', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListJoinApplications::class)->assertActionHasUrl('joinPoster', route('join.poster'));
});

it('shows a QR of the invite link on the member home', function () {
    $member = User::factory()->member($this->branch)->create();
    $svg = app(QrLabel::class)->svgForUrl(Referral::linkFor($member));

    $this->actingAs($member)->get(route('member.page', 'invite'))
        ->assertOk()
        ->assertSee('data-invite-qr', false)
        ->assertSee($svg, false);
});

it('keeps the gear sticker QR the same', function () {
    $qr = app(QrLabel::class);
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);

    expect($qr->svg($item))->toBe($qr->svgForUrl($qr->url($item)));
});
