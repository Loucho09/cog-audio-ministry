<?php

use App\Enums\EquipmentCheckResult;
use App\Enums\EquipmentStatus;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Equipment\RelationManagers\ChecksRelationManager;
use App\Models\Branch;
use App\Models\EquipmentCheck;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Notifications\EquipmentChecksDue;
use App\Services\EquipmentChecks;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->freezeSecond(); // the database keeps whole seconds
    $this->branchA = Branch::factory()->create(['name' => 'COG Trece']);
    $this->branchB = Branch::factory()->create(['name' => 'COG Silang']);
    $this->adminA = User::factory()->branchAdmin($this->branchA)->create();
    $this->adminB = User::factory()->branchAdmin($this->branchB)->create();
    $this->super = User::factory()->superAdmin()->create();
    $this->member = User::factory()->member($this->branchA)->create();
    $this->checks = app(EquipmentChecks::class);
});

function gearIn(Branch $branch, array $attributes = []): EquipmentItem
{
    return EquipmentItem::factory()->create(['branch_id' => $branch->id, ...$attributes]);
}

// Due rules

it('is due when never checked', function () {
    $item = gearIn($this->branchA, ['last_checked_at' => null]);

    expect($this->checks->isDue($item))->toBeTrue()
        ->and($this->checks->nextCheckAt($item)->equalTo(now()))->toBeTrue();
});

it('is not due 6 days after a check, and due at 7 days', function () {
    $six = gearIn($this->branchA, ['last_checked_at' => now()->subDays(6)]);
    $seven = gearIn($this->branchA, ['last_checked_at' => now()->subDays(7)]);

    expect($this->checks->isDue($six))->toBeFalse()
        ->and($this->checks->isDue($seven))->toBeTrue()
        ->and($this->checks->nextCheckAt($six)->equalTo(now()->addDay()))->toBeTrue()
        ->and($this->checks->due(EquipmentItem::query())->pluck('id')->all())->toBe([$seven->id]);
});

it('never makes retired gear due, and waits for borrowed gear to come back', function () {
    $retired = gearIn($this->branchA, ['status' => EquipmentStatus::Retired]);
    $borrowed = gearIn($this->branchA, ['status' => EquipmentStatus::Borrowed]);
    $repair = gearIn($this->branchA, ['status' => EquipmentStatus::Maintenance]);

    expect($this->checks->isDue($retired))->toBeFalse()
        ->and($this->checks->isDue($borrowed))->toBeFalse()
        ->and($this->checks->isDue($repair))->toBeTrue()
        ->and($this->checks->nextCheckAt($retired))->toBeNull()
        ->and($this->checks->nextCheckAt($borrowed))->toBeNull()
        ->and($this->checks->due(EquipmentItem::query())->pluck('id')->all())->toBe([$repair->id]);
});

// Marking a check

it('marks a check OK: sets last checked and keeps the status', function () {
    $item = gearIn($this->branchA, ['status' => EquipmentStatus::Available]);

    $check = $this->checks->markChecked($this->adminA, $item, EquipmentCheckResult::Ok, 'All good');

    expect($item->fresh()->last_checked_at->equalTo(now()))->toBeTrue()
        ->and($item->fresh()->status)->toBe(EquipmentStatus::Available)
        ->and($check->result)->toBe(EquipmentCheckResult::Ok)
        ->and($check->note)->toBe('All good')
        ->and($check->checked_by)->toBe($this->adminA->id)
        ->and($check->branch_id)->toBe($this->branchA->id)
        ->and($this->checks->isDue($item->fresh()))->toBeFalse();
});

it('sets gear to Maintenance on Needs repair, but never a borrowed or retired item', function () {
    $available = gearIn($this->branchA);
    $borrowed = gearIn($this->branchA, ['status' => EquipmentStatus::Borrowed]);
    $retired = gearIn($this->branchA, ['status' => EquipmentStatus::Retired]);

    foreach ([$available, $borrowed, $retired] as $item) {
        $this->checks->markChecked($this->adminA, $item, EquipmentCheckResult::NeedsRepair);
    }

    expect($available->fresh()->status)->toBe(EquipmentStatus::Maintenance)
        ->and($borrowed->fresh()->status)->toBe(EquipmentStatus::Borrowed)
        ->and($retired->fresh()->status)->toBe(EquipmentStatus::Retired)
        ->and($borrowed->fresh()->last_checked_at)->not->toBeNull();
});

it('lets only admins of the branch mark a check', function () {
    $item = gearIn($this->branchA);

    expect(fn () => $this->checks->markChecked($this->member, $item, EquipmentCheckResult::Ok))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->checks->markChecked($this->adminB, $item, EquipmentCheckResult::Ok))->toThrow(AuthorizationException::class);

    $this->checks->markChecked($this->super, $item, EquipmentCheckResult::Ok);

    expect(EquipmentCheck::query()->pluck('checked_by')->all())->toBe([$this->super->id]);
});

it('keeps every check as history, newest first, and survives a deleted checker', function () {
    $item = gearIn($this->branchA);
    $this->checks->markChecked($this->adminA, $item, EquipmentCheckResult::Ok);
    $this->travel(8)->days();
    $this->checks->markChecked($this->adminA, $item, EquipmentCheckResult::NeedsRepair, 'Loose cable');

    $this->adminA->delete();

    expect($item->checks()->latest('checked_at')->get())
        ->toHaveCount(2)
        ->sequence(
            fn ($check) => $check->note->toBe('Loose cable')->checked_by->toBeNull(),
            fn ($check) => $check->result->toBe(EquipmentCheckResult::Ok),
        );
});

// Filament list

it('shows the next check column and the due filter in the gear list', function () {
    Filament::setCurrentPanel('admin');
    $due = gearIn($this->branchA, ['name' => 'Due Mic']);
    $fine = gearIn($this->branchA, ['name' => 'Fine Mic', 'last_checked_at' => now()->subDay()]);

    $this->actingAs($this->adminA);

    Livewire::test(ListEquipment::class)
        ->assertTableColumnExists('next_check')
        ->assertSee('Never checked')
        ->filterTable('due')
        ->assertCanSeeTableRecords([$due])
        ->assertCanNotSeeTableRecords([$fine]);
});

it('marks a check from the gear list row action', function () {
    Filament::setCurrentPanel('admin');
    $item = gearIn($this->branchA);
    $this->actingAs($this->adminA);

    Livewire::test(ListEquipment::class)
        ->callTableAction('markChecked', $item, ['result' => 'needs_repair', 'note' => 'Mesh dented'])
        ->assertHasNoTableActionErrors();

    expect($item->fresh()->status)->toBe(EquipmentStatus::Maintenance)
        ->and($item->checks()->first()->note)->toBe('Mesh dented');
});

it('rejects a note longer than 500 characters', function () {
    Filament::setCurrentPanel('admin');
    $item = gearIn($this->branchA);
    $this->actingAs($this->adminA);

    Livewire::test(ListEquipment::class)
        ->callTableAction('markChecked', $item, ['result' => 'ok', 'note' => str_repeat('x', 501)])
        ->assertHasTableActionErrors(['note']);

    expect(EquipmentCheck::count())->toBe(0);
});

it('marks many items checked with the bulk action', function () {
    Filament::setCurrentPanel('admin');
    $one = gearIn($this->branchA);
    $two = gearIn($this->branchA);
    $this->actingAs($this->adminA);

    Livewire::test(ListEquipment::class)
        ->callTableBulkAction('markCheckedBulk', [$one, $two], ['result' => 'ok'])
        ->assertHasNoTableBulkActionErrors();

    expect(EquipmentCheck::count())->toBe(2)
        ->and($this->checks->isDue($one->fresh()))->toBeFalse()
        ->and($this->checks->isDue($two->fresh()))->toBeFalse();
});

it('does not let another branch admin mark a check from the list', function () {
    Filament::setCurrentPanel('admin');
    $item = gearIn($this->branchA);
    $this->actingAs($this->adminB);

    try {
        Livewire::test(ListEquipment::class)->callTableAction('markChecked', $item, ['result' => 'ok']);
    } catch (Throwable) {
        // The row is not in the branch-scoped query.
    }

    expect(EquipmentCheck::count())->toBe(0)->and($item->fresh()->last_checked_at)->toBeNull();
});

it('lets a super-admin mark any branch from the list', function () {
    Filament::setCurrentPanel('admin');
    $item = gearIn($this->branchB);
    $this->actingAs($this->super);

    Livewire::test(ListEquipment::class)
        ->callTableAction('markChecked', $item, ['result' => 'ok'])
        ->assertHasNoTableActionErrors();

    expect(EquipmentCheck::count())->toBe(1);
});

it('keeps members out of the gear list', function () {
    $this->actingAs($this->member)->get('/admin/equipment')->assertRedirect(route('dashboard'));
});

it('shows the last checks on the item edit page', function () {
    Filament::setCurrentPanel('admin');
    $item = gearIn($this->branchA);
    $this->checks->markChecked($this->adminA, $item, EquipmentCheckResult::NeedsRepair, 'Crackles');
    $this->actingAs($this->adminA);

    Livewire::test(ChecksRelationManager::class, ['ownerRecord' => $item, 'pageClass' => EditEquipment::class])
        ->assertOk()
        ->assertSee('Crackles')
        ->assertSee('Needs repair')
        ->assertSee($this->adminA->name);
});

// QR gear page

it('shows the Mark checked form only to admins allowed for the item', function () {
    $item = gearIn($this->branchA);
    $url = route('equipment.scan', $item);
    $action = route('equipment.check', $item);

    $this->actingAs($this->adminA)->get($url)->assertOk()->assertSee($action, false)->assertSee('Weekly check');
    $this->actingAs($this->super)->get($url)->assertOk()->assertSee($action, false);
    $this->actingAs($this->member)->get($url)->assertOk()->assertDontSee($action, false)->assertDontSee('Weekly check');
    $this->actingAs($this->adminB)->get($url)->assertOk()->assertDontSee($action, false);
});

it('marks a check from the QR page', function () {
    $item = gearIn($this->branchA);

    $this->actingAs($this->adminA)->post(route('equipment.check', $item), ['result' => 'needs_repair', 'note' => 'Needs new battery door'])
        ->assertRedirect(route('equipment.scan', $item))
        ->assertSessionHas('status');

    expect($item->fresh()->status)->toBe(EquipmentStatus::Maintenance)
        ->and($item->checks()->first()->note)->toBe('Needs new battery door');
});

it('refuses a check on the QR page for members and other-branch admins', function () {
    $item = gearIn($this->branchA);

    $this->post(route('equipment.check', $item), ['result' => 'ok'])->assertRedirect(route('login'));
    $this->actingAs($this->member)->post(route('equipment.check', $item), ['result' => 'ok'])->assertForbidden();
    $this->actingAs($this->adminB)->post(route('equipment.check', $item), ['result' => 'ok'])->assertForbidden();

    expect(EquipmentCheck::count())->toBe(0);

    $this->actingAs($this->super)->post(route('equipment.check', $item), ['result' => 'ok'])->assertRedirect();

    expect(EquipmentCheck::count())->toBe(1);
});

it('validates the QR check result and note', function () {
    $item = gearIn($this->branchA);

    $this->actingAs($this->adminA)->post(route('equipment.check', $item), ['result' => 'broken', 'note' => str_repeat('x', 501)])
        ->assertSessionHasErrors(['result', 'note']);

    expect(EquipmentCheck::count())->toBe(0);
});

// Weekly reminder

it('sends one Alert per branch with due gear to its admins, and one combined Alert to super-admins', function () {
    Notification::fake();
    gearIn($this->branchA);
    gearIn($this->branchA, ['last_checked_at' => now()->subDays(9)]);
    gearIn($this->branchA, ['last_checked_at' => now()->subDay()]);
    gearIn($this->branchB, ['last_checked_at' => now()->subDay()]);
    gearIn($this->branchB, ['status' => EquipmentStatus::Retired]);
    $secondA = User::factory()->branchAdmin($this->branchA)->create();

    $this->artisan('equipment:check-reminders')->assertSuccessful();

    foreach ([$this->adminA, $secondA] as $admin) {
        Notification::assertSentTo($admin, EquipmentChecksDue::class, function (EquipmentChecksDue $n, array $channels) use ($admin) {
            $data = $n->toArray($admin);

            return $channels === ['database'] && $n->count === 2
                && str_contains($data['message'], '2 gear items are due for a check')
                && str_contains($data['url'], '/admin/equipment?')
                && str_contains(urldecode($data['url']), 'filters[due][isActive]=1');
        });
    }
    Notification::assertSentToTimes($this->super, EquipmentChecksDue::class, 1);
    Notification::assertSentTo($this->super, EquipmentChecksDue::class, fn (EquipmentChecksDue $n) => $n->count === 2 && $n->branch === null);
    Notification::assertNotSentTo([$this->adminB, $this->member], EquipmentChecksDue::class);
});

it('sends nothing when no gear is due', function () {
    Notification::fake();
    gearIn($this->branchA, ['last_checked_at' => now()->subDay()]);

    $this->artisan('equipment:check-reminders')->assertSuccessful();

    Notification::assertNothingSent();
});

it('opens the due gear list from the Alert', function () {
    Filament::setCurrentPanel('admin');
    gearIn($this->branchA);
    $this->artisan('equipment:check-reminders');
    $alert = $this->adminA->notifications()->firstOrFail();

    $this->actingAs($this->adminA)->post(route('notifications.read', $alert->id))
        ->assertRedirect($alert->data['url']);
});

it('schedules the reminder on Saturdays at 08:00 Manila time', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains((string) $e->command, 'equipment:check-reminders'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 8 * * 6')
        ->and($event->timezone)->toBe('Asia/Manila')
        ->and($event->withoutOverlapping)->toBeTrue();
});
