<?php

use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Services\EquipmentLoanService;

// Scan gear (accounts Platinum S7): the camera card and the item card, with only the allowed action buttons.

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->member = User::factory()->member($this->branch)->create();
    $this->url = route('equipment.scan', $this->item);
});

it('renders the scanner viewfinder, the torch and flip pills and the type-code link', function () {
    $this->actingAs($this->member)->get(route('equipment.scanner'))
        ->assertOk()
        ->assertSee('data-viewfinder', false)
        ->assertSee('class="ac-cam"', false)
        ->assertSee("'denied', 'nocamera', 'insecure', 'error'", false)
        ->assertSee('torchAvailable', false)
        ->assertSee('canFlip', false)
        ->assertSee('href="#code"', false)
        ->assertSee('Type the code instead')
        ->assertSee('id="code"', false);
});

it('shows the item card and only a borrow action when the item is free', function () {
    $html = $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('data-item-card', false)
        ->assertSee($this->item->name)
        ->assertSee('Ready to borrow')
        ->assertSee('action="'.route('equipment.borrow', $this->item).'"', false)
        ->assertDontSee(route('equipment.return', $this->item), false)
        ->getContent();

    expect(substr_count($html, 'action="'.$this->url.'/'))->toBe(1)
        ->and(substr_count($html, 'name="condition"'))->toBe(0);
});

it('shows the borrower only the three return tiles, posting to the return route', function () {
    app(EquipmentLoanService::class)->borrow($this->member, $this->item);

    $html = $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertSee('Who has it')
        ->assertSee('Borrowed by you')
        ->assertSee('action="'.route('equipment.return', $this->item).'"', false)
        ->assertDontSee(route('equipment.borrow', $this->item), false)
        ->getContent();

    expect(substr_count($html, 'name="condition" value="'))->toBe(3);
});

it('shows a teammate no action tiles for gear someone else holds', function () {
    $other = User::factory()->member($this->branch)->create();
    app(EquipmentLoanService::class)->borrow($other, $this->item);

    $this->actingAs($this->member)->get($this->url)
        ->assertOk()
        ->assertDontSee('Who has it')
        ->assertDontSee(route('equipment.borrow', $this->item), false)
        ->assertDontSee(route('equipment.return', $this->item), false)
        ->assertSee(route('equipment.scanner'), false);
});
