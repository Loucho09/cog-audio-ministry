<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;
use App\Notifications\QuietMembersFound;
use App\Services\QuietMembers;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $old = now()->subDays(90);

    $this->quiet = User::factory()->member($this->branch)->create(['name' => 'Quinn Quiet', 'created_at' => $old, 'last_seen_at' => $old]);
    $this->neverSeen = User::factory()->member($this->branch)->create(['name' => 'Nora Never', 'created_at' => $old]);
    $this->newcomer = User::factory()->member($this->branch)->create(['name' => 'Nico New']);
    $this->online = User::factory()->member($this->branch)->create(['name' => 'Olive Online', 'created_at' => $old, 'last_seen_at' => now()->subDays(3)]);
    $this->serving = User::factory()->member($this->branch)->create(['name' => 'Sam Serving', 'created_at' => $old, 'last_seen_at' => $old]);
    $this->elsewhere = User::factory()->member($this->other)->create(['name' => 'Elle Elsewhere', 'created_at' => $old, 'last_seen_at' => $old]);

    $event = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->subDays(10), 'ends_at' => now()->subDays(10)->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $this->serving->id, 'status' => DutyStatus::Accepted]);
});

it('lists members with no duty and no sign-in for 60 days', function () {
    expect(app(QuietMembers::class)->list($this->branch->id)->pluck('name')->all())->toBe(['Nora Never', 'Quinn Quiet']);
});

it('records the last sign-in', function () {
    event(new Login('web', $this->quiet, false));

    expect($this->quiet->fresh()->last_seen_at->isToday())->toBeTrue()
        ->and(app(QuietMembers::class)->list($this->branch->id)->pluck('name')->all())->toBe(['Nora Never']);
});

it('emails each branch admin their own quiet members and the super-admin everyone', function () {
    Notification::fake();
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $otherAdmin = User::factory()->branchAdmin($this->other)->create();
    $super = User::factory()->superAdmin()->create();

    $this->artisan('members:check-quiet')->assertSuccessful();

    Notification::assertSentTo($admin, QuietMembersFound::class, fn ($n) => collect($n->members)->pluck('name')->all() === ['Nora Never', 'Quinn Quiet']);
    Notification::assertSentTo($otherAdmin, QuietMembersFound::class, fn ($n) => collect($n->members)->pluck('name')->all() === ['Elle Elsewhere']);
    Notification::assertSentTo($super, QuietMembersFound::class, fn ($n) => count($n->members) === 3);
});

it('shows the list with a friendly message on the Reports page', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    Livewire::test(Reports::class)
        ->assertSee('Quinn Quiet')
        ->assertSee('Hi Quinn! We have missed you on the audio team.')
        ->assertDontSee('Elle Elsewhere')
        ->assertDontSee('Olive Online');
});
