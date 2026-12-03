<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Services\AdminOverview;
use App\Services\AnnouncementPins;
use App\Services\WeekBoard;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

function ov(): AdminOverview
{
    return app(AdminOverview::class);
}

/** A service this week (Tuesday evening) with one duty role of $quantity seats. @return array{0: Event, 1: DutyRole} */
function ovEvent(Branch $branch, int $quantity = 1): array
{
    $start = WeekBoard::mondayOf()->addDay()->setTime(19, 0);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => 'Revival Night', 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => 'Sound']);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $quantity]);

    return [$event, $role];
}

function ovDuty(Event $event, DutyRole $role, DutyStatus $status, array $extra = []): DutyAssignment
{
    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => User::factory()->member($event->branch)->create()->id, 'status' => $status,
    ] + $extra);
}

function ovLoan(Branch $branch, array $extra = []): EquipmentLoan
{
    $item = EquipmentItem::factory()->create(['branch_id' => $branch->id]);

    return EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => User::factory()->member($branch)->create()->id] + $extra);
}

beforeEach(function () {
    $this->a = Branch::factory()->create(['name' => 'Alpha']);
    $this->b = Branch::factory()->create(['name' => 'Bravo']);
    $this->admin = User::factory()->branchAdmin($this->a)->create();
    $this->super = User::factory()->superAdmin()->create();
    $this->member = User::factory()->member($this->a)->create();
});

function ovSeed($test): void
{
    foreach ([$test->a, $test->b] as $i => $branch) {
        $n = $i + 1;
        JoinApplication::factory()->pending()->count($n)->create(['branch_id' => $branch->id]);
        [$event, $role] = ovEvent($branch, 2);
        ovDuty($event, $role, DutyStatus::Accepted);
        ovDuty($event, $role, DutyStatus::SwapRequested);
        // Covers only count while the service is still ahead, so this one is next week.
        [$next, $nextRole] = rosterEvent(like: Event::factory()->create(['branch_id' => $branch->id]));
        $duty = ovDuty($next, $nextRole, DutyStatus::SwapRequested);
        DutySwap::create([
            'branch_id' => $branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id,
            'claimed_by' => User::factory()->member($branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
        ]);
        ovLoan($branch, ['due_at' => now()->subDay()]);
        ovLoan($branch);
    }
}

it('shows a branch-admin only their own branch', function () {
    ovSeed($this);

    $branch = ov()->branchFor($this->admin, null);
    expect($branch->id)->toBe($this->a->id);

    $counts = ov()->counts($this->admin, $branch);
    expect($counts->applications)->toBe(1)->and($counts->covers)->toBe(1)->and($counts->gearOut)->toBe(2)
        ->and($counts->gearOverdue)->toBe(1)->and($counts->emptySpots)->toBe(0);

    expect(ov()->servicesThisWeek($this->admin, $branch))->toHaveCount(1)
        ->and(ov()->servicesThisWeek($this->admin, $branch)->first()->event->branch_id)->toBe($this->a->id);

    // Even when handed the other branch, the scope returns nothing of it.
    expect(ov()->counts($this->admin, $this->b)->applications)->toBe(0)
        ->and(ov()->servicesThisWeek($this->admin, $this->b))->toBeEmpty()
        ->and(ov()->recentActivity($this->admin, $this->b))->toBeEmpty();

    $texts = ov()->recentActivity($this->admin, $branch, 50);
    expect($texts)->not->toBeEmpty();
    expect(ov()->recentActivity($this->admin, null, 50)->count())->toBe($texts->count());
});

it('refuses a branch-admin who asks for another branch', function () {
    expect(fn () => ov()->branchFor($this->admin, $this->b->id))->toThrow(AuthorizationException::class);
    expect(ov()->branchFor($this->admin, $this->a->id)->id)->toBe($this->a->id);
});

it('lets the super-admin see all branches, and per-branch counts add up', function () {
    ovSeed($this);

    expect(ov()->branchFor($this->super, null))->toBeNull()
        ->and(ov()->branchFor($this->super, $this->b->id)->id)->toBe($this->b->id);

    $all = ov()->counts($this->super, null);
    $a = ov()->counts($this->super, $this->a);
    $b = ov()->counts($this->super, $this->b);

    expect($all->applications)->toBe(3)->and($a->applications + $b->applications)->toBe($all->applications)
        ->and($a->covers + $b->covers)->toBe($all->covers)
        ->and($a->gearOut + $b->gearOut)->toBe($all->gearOut)
        ->and($a->gearOverdue + $b->gearOverdue)->toBe($all->gearOverdue)
        ->and($a->emptySpots + $b->emptySpots)->toBe($all->emptySpots)
        ->and(ov()->servicesThisWeek($this->super, null))->toHaveCount(2);
});

it('fails closed for a member on every method', function () {
    expect(fn () => ov()->branchFor($this->member, null))->toThrow(AuthorizationException::class);
    expect(fn () => ov()->counts($this->member, null))->toThrow(AuthorizationException::class);
    expect(fn () => ov()->servicesThisWeek($this->member, null))->toThrow(AuthorizationException::class);
    expect(fn () => ov()->recentActivity($this->member, null))->toThrow(AuthorizationException::class);
});

it('sends a guest to login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('works out fill numbers for a service this week', function () {
    [$event, $role] = ovEvent($this->a, 4);
    ovDuty($event, $role, DutyStatus::Accepted);
    ovDuty($event, $role, DutyStatus::Assigned);
    ovDuty($event, $role, DutyStatus::SwapRequested);
    // 4th seat is empty. A declined row on an extra seat would count as needing someone too.

    $fill = ov()->servicesThisWeek($this->admin, $this->a)->first();

    expect($fill->total)->toBe(4)->and($fill->filled)->toBe(3)->and($fill->empty)->toBe(1)->and($fill->cover)->toBe(1)
        ->and($fill->url)->toBe(route('roster.board', ['week' => WeekBoard::mondayOf()->toDateString(), 'branch' => $this->a->id]));
    expect(ov()->counts($this->admin, $this->a)->emptySpots)->toBe(1);
});

it('counts a declined seat as needing someone', function () {
    [$event, $role] = ovEvent($this->a, 1);
    ovDuty($event, $role, DutyStatus::Declined);

    $fill = ov()->servicesThisWeek($this->admin, $this->a)->first();

    expect($fill->total)->toBe(1)->and($fill->empty)->toBe(1)->and($fill->filled)->toBe(0);
});

it('lists recent activity newest first with a limit and plain text', function () {
    [$event, $role] = ovEvent($this->a);
    $duty = ovDuty($event, $role, DutyStatus::Accepted, ['responded_at' => now()->subMinutes(10)]);
    $duty->user->update(['name' => 'Maria Santos']);
    $app = JoinApplication::factory()->pending()->create(['branch_id' => $this->a->id, 'full_name' => 'Juan Dela Cruz']);
    $app->forceFill(['created_at' => now()->subMinutes(5)])->save();
    $loan = ovLoan($this->a, ['borrowed_at' => now()->subMinutes(20)]);
    $loan->borrower->update(['name' => 'Pedro Reyes']);
    $loan->item->update(['name' => 'Mic 1']);
    ovLoan($this->b, ['borrowed_at' => now()->subMinute()]);

    $items = ov()->recentActivity($this->admin, $this->a);

    expect($items->pluck('kind')->all())->toBe(['applied', 'duty-yes', 'gear-borrowed'])
        ->and($items[0]->text)->toBe('Juan asked to join')
        ->and($items[1]->text)->toBe('Maria said yes to Sound')
        ->and($items[2]->text)->toBe('Pedro borrowed Mic 1')
        ->and($items[0]->at->gte($items[1]->at))->toBeTrue();

    expect(ov()->recentActivity($this->admin, $this->a, 2)->pluck('kind')->all())->toBe(['applied', 'duty-yes']);
});

it('counts who has seen an announcement (never sent = 0 of the members it is for)', function () {
    $post = Announcement::factory()->create(['branch_id' => $this->a->id]);
    $other = Announcement::factory()->create(['branch_id' => $this->a->id]);

    expect(app(AnnouncementPins::class)->seenBy($post))->toMatchObject(['seen' => 0, 'total' => 1]);

    foreach ([[$post, true], [$post, false], [$post, false], [$other, true]] as [$announcement, $read]) {
        DatabaseNotification::create([
            'id' => (string) Str::uuid(), 'type' => AnnouncementPosted::class,
            'notifiable_type' => User::class, 'notifiable_id' => User::factory()->member($this->a)->create()->id,
            'data' => ['announcement_id' => $announcement->id], 'read_at' => $read ? now() : null,
        ]);
    }

    expect(app(AnnouncementPins::class)->seenBy($post))->toMatchObject(['seen' => 1, 'total' => 3])
        ->and(app(AnnouncementPins::class)->seenBy($other))->toMatchObject(['seen' => 1, 'total' => 1]);
});

it('orders activity at the same moment by kind, then by record, the same way every time', function () {
    $at = now()->subHour()->startOfSecond();
    $item = fn (string $name) => EquipmentItem::factory()->create(['branch_id' => $this->a->id, 'name' => $name])->id;
    $borrower = User::factory()->member($this->a)->create(['name' => 'Ben']);

    EquipmentLoan::factory()->create(['equipment_item_id' => $item('Mic Two'), 'user_id' => $borrower->id, 'borrowed_at' => $at, 'returned_at' => $at]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item('Mic One'), 'user_id' => $borrower->id, 'borrowed_at' => $at, 'returned_at' => null]);

    $kinds = ov()->recentActivity($this->admin, $this->a, 10)->map(fn ($i) => $i->kind.':'.$i->text)->all();

    expect($kinds)->toHaveCount(3)
        ->and($kinds[0])->toStartWith('gear-borrowed')->toContain('Mic Two')
        ->and($kinds[1])->toStartWith('gear-borrowed')->toContain('Mic One')
        ->and($kinds[2])->toStartWith('gear-returned')
        ->and(ov()->recentActivity($this->admin, $this->a, 10)->map(fn ($i) => $i->kind.':'.$i->text)->all())->toBe($kinds);
});

it('counts gear out and overdue together', function () {
    $borrower = User::factory()->member($this->a)->create();
    foreach ([now()->subDay(), now()->addDay(), null] as $due) {
        EquipmentLoan::factory()->open()->create([
            'equipment_item_id' => EquipmentItem::factory()->create(['branch_id' => $this->a->id])->id,
            'user_id' => $borrower->id, 'due_at' => $due,
        ]);
    }

    $counts = ov()->counts($this->admin, $this->a);

    expect($counts->gearOut)->toBe(3)->and($counts->gearOverdue)->toBe(1)
        ->and(ov()->counts($this->admin, null)->gearOut)->toBe(3);
});
