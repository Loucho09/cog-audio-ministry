<?php

use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Support\QrLabel;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->foreign = EquipmentItem::factory()->create(['branch_id' => $this->other->id]);
    $this->member = User::factory()->member($this->branch)->create();
});

it('sends a guest to login', function () {
    $this->get(route('equipment.scanner'))->assertRedirect(route('login'));
    $this->post(route('equipment.scanner.code'), ['code' => 'EQ-1'])->assertRedirect(route('login'));
});

it('shows the scanner page to a member', function () {
    $this->actingAs($this->member)->get(route('equipment.scanner'))
        ->assertOk()
        ->assertSee('CH', false)
        ->assertSee('equipmentScanner({ origin: ', false)
        ->assertSee('Type the code instead')
        ->assertSee('Need help?')
        ->assertSee('Camera blocked?')
        ->assertSee('like EQ-0012')
        ->assertSee(route('equipment.scanner.code'), false);
});

it('redirects an own-branch code to the item page, in any accepted format', function (string $format) {
    $code = match ($format) {
        'label' => app(QrLabel::class)->shortCode($this->item),
        'lower' => 'eq-'.$this->item->id,
        'plain' => '  '.$this->item->id.' ',
    };

    $this->actingAs($this->member)->post(route('equipment.scanner.code'), ['code' => $code])
        ->assertRedirect(route('equipment.scan', $this->item));
})->with(['label', 'lower', 'plain']);

it('rejects another branch code and keeps the input', function () {
    $this->actingAs($this->member)->from(route('equipment.scanner'))
        ->post(route('equipment.scanner.code'), ['code' => 'EQ-'.$this->foreign->id])
        ->assertRedirect(route('equipment.scanner'))
        ->assertSessionHasErrors(['code' => __('terms.gear.not_found_branch')])
        ->assertSessionHasInput('code', 'EQ-'.$this->foreign->id);
});

it('lets a super-admin find any branch', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->post(route('equipment.scanner.code'), ['code' => 'EQ-'.$this->foreign->id])
        ->assertRedirect(route('equipment.scan', $this->foreign));
});

it('gives a super-admin a branch-free not-found message', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->from(route('equipment.scanner'))
        ->post(route('equipment.scanner.code'), ['code' => 'EQ-999999'])
        ->assertRedirect(route('equipment.scanner'))
        ->assertSessionHasErrors(['code' => __('terms.gear.not_found')]);
});

it('errors on an unknown id', function () {
    $this->actingAs($this->member)->from(route('equipment.scanner'))
        ->post(route('equipment.scanner.code'), ['code' => 'EQ-99999'])
        ->assertSessionHasErrors('code');
});

it('validates the code format', function (?string $code) {
    $this->actingAs($this->member)->from(route('equipment.scanner'))
        ->post(route('equipment.scanner.code'), ['code' => $code])
        ->assertRedirect(route('equipment.scanner'))
        ->assertSessionHasErrors('code');
})->with([null, '', 'abc', 'EQ-', 'EQ-12x', '12; drop', 'XX-0012']);

it('throttles to 10 attempts a minute', function () {
    $this->actingAs($this->member);

    foreach (range(1, 10) as $i) {
        $this->post(route('equipment.scanner.code'), ['code' => 'EQ-99999'])->assertStatus(302);
    }

    $this->post(route('equipment.scanner.code'), ['code' => 'EQ-99999'])->assertStatus(429);
});

it('shows the Scan gear link on the member dashboard, even with no loans', function () {
    $this->actingAs($this->member)->get(route('member.page', 'me'))
        ->assertOk()
        ->assertSee('aria-label="Scan gear"', false)
        ->assertSee('Borrow or return gear')
        ->assertSee('href="'.route('equipment.scanner').'"', false);
});

it('puts Scan gear in the Add pop-up of the admin bottom bar (not the old dashboard gear card)', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain('aria-labelledby="borrowed-heading"')
        ->and(Str::betweenFirst($html, 'data-admin-bottom', '</nav>'))->toContain('aria-controls="admin-add"')
        ->and(Str::after($html, 'id="admin-add"'))->toContain('href="'.route('equipment.scanner').'" data-add-item="scan"');
});
