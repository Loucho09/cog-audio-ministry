<?php

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\EquipmentLoanService;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->member = User::factory()->member($this->branch)->create();
    $this->url = route('equipment.scan', $this->item);
});

it('sends a guest to login and back to the item page', function () {
    $this->get($this->url)->assertRedirect(route('login'));

    $this->post('/login', ['email' => $this->member->email, 'password' => 'password'])
        ->assertRedirect($this->url);
});

it('returns 404 for an unknown token', function () {
    $this->actingAs($this->member)->get('/e/'.str_repeat('x', 32))->assertNotFound();
});

it('shows the item and a borrow button, and borrows', function () {
    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee($this->item->name)
        ->assertSee('Borrow')
        ->assertSee('name="_token"', false)
        ->assertSee(route('equipment.borrow', $this->item), false);

    $this->actingAs($this->member)->post(route('equipment.borrow', $this->item))
        ->assertRedirect($this->url)
        ->assertSessionHas('status', 'Borrowed. Please return it when you are done.');

    expect(EquipmentLoan::where('equipment_item_id', $this->item->id)->open()->count())->toBe(1)
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Borrowed);
});

it('flashes an error when borrowing twice', function () {
    $this->actingAs($this->member)->post(route('equipment.borrow', $this->item));
    $this->actingAs($this->member)->post(route('equipment.borrow', $this->item))
        ->assertRedirect($this->url)
        ->assertSessionHas('error');

    expect(EquipmentLoan::count())->toBe(1);
});

it('shows the return form to the borrower and returns', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('Borrowed by you')
        ->assertSee('Missing a part')
        ->assertSee('Good')
        ->assertSee('value="damaged"', false)
        ->assertSee(route('equipment.return', $this->item), false)
        ->assertSee('name="_token"', false);

    $this->actingAs($this->member)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok', 'note' => 'All good'])
        ->assertRedirect($this->url)
        ->assertSessionHas('status', 'Returned. Thank you!');

    $loan = EquipmentLoan::first();
    expect($loan->returned_at)->not->toBeNull()
        ->and($loan->return_condition)->toBe(ReturnCondition::Ok)
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('rejects an invalid condition and a note over 500 characters', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $this->actingAs($this->member)->from($this->url)
        ->post(route('equipment.return', $this->item), ['condition' => 'broken'])
        ->assertSessionHasErrors('condition');

    $this->actingAs($this->member)->from($this->url)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok', 'note' => str_repeat('a', 501)])
        ->assertSessionHasErrors('note');

    expect(EquipmentLoan::open()->count())->toBe(1);
});

it('does not let a member return someone else\'s item', function () {
    $borrower = User::factory()->member($this->branch)->create(['name' => 'Maria Santos']);
    app(EquipmentLoanService::class)->borrow($borrower, $this->item);

    $this->actingAs($this->member)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok'])
        ->assertRedirect($this->url)
        ->assertSessionHas('error');

    expect(EquipmentLoan::open()->count())->toBe(1);
});

it('shows only the borrower first name to others', function () {
    $borrower = User::factory()->member($this->branch)->create(['name' => 'Maria Santos', 'email' => 'maria.secret@example.test']);
    app(EquipmentLoanService::class)->borrow($borrower, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('Borrowed by Maria')
        ->assertDontSee('Santos')
        ->assertDontSee('maria.secret@example.test')
        ->assertDontSee(route('equipment.return', $this->item), false);
});

it('shows not available for maintenance items', function () {
    $this->item->update(['status' => EquipmentStatus::Maintenance]);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('Being fixed')
        ->assertSee('Tell your admin')
        ->assertDontSee(route('equipment.borrow', $this->item), false);
});

it('shows read-only info to another branch and refuses borrowing', function () {
    $outsider = User::factory()->member($this->other)->create();

    $this->actingAs($outsider)->get($this->url)
        ->assertOk()
        ->assertSee('You can borrow gear from your own branch only.')
        ->assertDontSee(route('equipment.borrow', $this->item), false);

    $this->actingAs($outsider)->post(route('equipment.borrow', $this->item))
        ->assertRedirect($this->url)
        ->assertSessionHas('error');

    expect(EquipmentLoan::count())->toBe(0);
});

it('lets a super-admin and a branch admin borrow under the same rules', function () {
    $super = User::factory()->superAdmin()->create();
    $this->actingAs($super)->post(route('equipment.borrow', $this->item))->assertSessionHas('status');

    $item2 = EquipmentItem::factory()->create(['branch_id' => $this->other->id]);
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $this->actingAs($admin)->post(route('equipment.borrow', $item2))->assertSessionHas('error');
});

it('sends a guest post to login without borrowing', function () {
    $this->post(route('equipment.borrow', $this->item))->assertRedirect(route('login'));
    $this->post(route('equipment.return', $this->item), ['condition' => 'ok'])->assertRedirect(route('login'));

    expect(EquipmentLoan::count())->toBe(0);
});

it('throttles borrow and return posts', function () {
    $this->actingAs($this->member);

    foreach (range(1, 20) as $i) {
        $this->post(route('equipment.borrow', $this->item));
    }

    $this->post(route('equipment.borrow', $this->item))->assertStatus(429);
});

it('lets a same-branch admin return someone else\'s item from the scan page', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get($this->url)
        ->assertOk()
        ->assertSee('Bring back for them')
        ->assertSee(route('equipment.return', $this->item), false);

    $this->actingAs($admin)
        ->post(route('equipment.return', $this->item), ['condition' => 'damaged', 'note' => 'Cable frayed'])
        ->assertRedirect($this->url)
        ->assertSessionHas('status');

    $loan = EquipmentLoan::first();
    expect($loan->returned_at)->not->toBeNull()
        ->and((int) $loan->returned_by_id)->toBe($admin->id)
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Maintenance);
});

it('lets a super-admin return someone else\'s item from the scan page', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->get($this->url)->assertOk()->assertSee('Bring back for them');

    $this->actingAs($super)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok'])
        ->assertSessionHas('status');

    expect(EquipmentLoan::open()->count())->toBe(0);
});

it('hides return for them from members and other-branch admins', function () {
    $borrower = User::factory()->member($this->branch)->create();
    app(EquipmentLoanService::class)->borrow($borrower, $this->item);
    $outsideAdmin = User::factory()->branchAdmin($this->other)->create();

    $this->actingAs($this->member)->get($this->url)->assertOk()->assertDontSee('Bring back for them');
    $this->actingAs($outsideAdmin)->get($this->url)->assertOk()
        ->assertDontSee('Bring back for them')
        ->assertDontSee(route('equipment.return', $this->item), false);

    $this->actingAs($outsideAdmin)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok'])
        ->assertRedirect($this->url)
        ->assertSessionHas('error');

    expect(EquipmentLoan::open()->count())->toBe(1);
});

it('shows the borrower a plain return button, not return for them', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('How is it?')
        ->assertDontSee('Bring back for them');
});

it('hides return for them from a branch admin with no branch', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $orphan = User::factory()->branchAdmin($this->branch)->create();
    $orphan->forceFill(['branch_id' => null])->save();

    $this->actingAs($orphan)->get($this->url)->assertOk()->assertDontSee('Bring back for them');

    $this->actingAs($orphan)
        ->post(route('equipment.return', $this->item), ['condition' => 'ok'])
        ->assertSessionHas('error');

    expect(EquipmentLoan::open()->count())->toBe(1);
});

it('submits each condition from its own button', function (string $value, EquipmentStatus $after) {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertSee('name="condition" value="'.$value.'"', false);

    $this->actingAs($this->member)
        ->post(route('equipment.return', $this->item), ['condition' => $value, 'note' => 'cable'])
        ->assertRedirect($this->url);

    expect(EquipmentLoan::first()->return_condition->value)->toBe($value)
        ->and($this->item->fresh()->status)->toBe($after);
})->with([
    ['ok', EquipmentStatus::Available],
    ['missing_parts', EquipmentStatus::Available],
    ['damaged', EquipmentStatus::Maintenance],
]);

it('tells a teammate who has the gear and what to do', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $mate = User::factory()->member($this->branch)->create();

    $this->actingAs($mate)->get($this->url)
        ->assertOk()
        ->assertSee('Borrowed by '.explode(' ', $this->member->name)[0])
        ->assertSee('Ask them to bring it back')
        ->assertDontSee(route('equipment.return', $this->item), false);
});

it('says not in use for retired gear', function () {
    $this->item->update(['status' => EquipmentStatus::Retired]);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('Not in use')
        ->assertSee('Pick other gear');
});

it('does not reveal the borrower to another branch', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $outsider = User::factory()->member($this->other)->create();

    $this->actingAs($outsider)->get($this->url)
        ->assertOk()
        ->assertSee('Belongs to '.$this->branch->name)
        ->assertDontSee('Ask them to bring it back')
        ->assertDontSee(route('equipment.return', $this->item), false);
});

it('does not leak live status to another branch', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);
    $outsider = User::factory()->member($this->other)->create();

    $this->actingAs($outsider)->get($this->url)
        ->assertOk()
        ->assertDontSee('Ready to borrow')
        ->assertDontSee('>Borrowed<', false)
        ->assertDontSee('Status');
});

it('sends the chosen condition in a hidden field so a disabled button cannot drop it', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertSee('<input type="hidden" name="condition"', false)
        ->assertSee("@click=\"condition = 'damaged'\"", false);
});
