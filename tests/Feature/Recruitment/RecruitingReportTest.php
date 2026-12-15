<?php

use App\Enums\HeardFrom;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Filament::setCurrentPanel('admin');
    $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->ross = User::factory()->member($this->branch)->create(['name' => 'Ross Reyes']);

    $make = function (string $status, ?string $heard, ?int $referrer = null, ?Branch $branch = null) {
        $app = JoinApplication::factory()->create(['branch_id' => ($branch ?? $this->branch)->id, 'heard_from' => $heard]);
        $app->forceFill(['status' => $status, 'referred_by_user_id' => $referrer])->save();
    };
    $make(JoinApplication::STATUS_APPROVED, HeardFrom::Friend->value, $this->ross->id);
    $make(JoinApplication::STATUS_APPROVED, HeardFrom::Facebook->value, $this->ross->id);
    $make(JoinApplication::STATUS_REJECTED, HeardFrom::Friend->value);
    $make(JoinApplication::STATUS_PENDING, null, $this->ross->id);
    $make(JoinApplication::STATUS_APPROVED, HeardFrom::Poster->value, null, $this->other);
});

it('shows a branch admin the recruiting numbers of their branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    Livewire::test(Reports::class)
        ->assertSee('4 applied · 2 approved · 1 not this time · 1 waiting')
        ->assertSee('67% of reviewed applications were approved')
        ->assertSee('December 2026')
        ->assertSee('A friend or family member')
        ->assertSee('Did not say')
        ->assertDontSee('Poster or QR code')
        ->assertSee('Ross Reyes')
        ->assertSee('3 invited · 2 approved');
});

it('shows a super-admin every branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(Reports::class)->assertSee('5 applied · 3 approved · 1 not this time · 1 waiting');
});
