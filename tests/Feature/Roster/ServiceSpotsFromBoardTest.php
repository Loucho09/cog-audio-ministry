<?php

use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\ServiceDutySlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

// "Spots" sheet on the empty week board: roster.service-spots.store / undo, the list buttons and the toast.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->revival = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Revival Night', 'day_of_week' => 2, 'start_time' => '19:00', 'is_active' => true]);
    $this->sunday = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '05:30', 'is_active' => true]);
    $this->other = Branch::factory()->create(['name' => 'Beta']);
    $this->foreign = Service::factory()->create(['branch_id' => $this->other->id, 'name' => 'Beta Night', 'day_of_week' => 3, 'start_time' => '19:00', 'is_active' => true]);
    $this->foreignRole = DutyRole::factory()->create(['branch_id' => $this->other->id, 'name' => 'Lights']);
    $this->boardUrl = route('roster.board', ['week' => '2026-12-07']);
});

/** @return array<string, mixed> */
function spotsPost(Service $service, array $slots, array $extra = []): array
{
    return $extra + ['service_spots' => '1', 'week' => '2026-12-07', 'service_id' => $service->id, 'slots' => $slots];
}

/** Alpine config is printed as JSON.parse('…') with escaped quotes: make it plain JSON text. */
function spotsJs(string $html): string
{
    return str_replace(chr(92).'u0022', '"', html_entity_decode($html, ENT_QUOTES));
}

test('saving goes back to the same week with a toast and Undo, and Undo works once', function () {
    $this->actingAs($this->admin)
        ->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 2], ['also_for' => [$this->sunday->id]]))
        ->assertRedirect($this->boardUrl.'#service-'.$this->revival->id)
        ->assertSessionHas('status', 'Spots saved for 2 services.');
    expect(ServiceDutySlot::count())->toBe(2);

    $html = $this->get($this->boardUrl)->assertOk()->getContent();
    expect($html)->toMatch('#data-spots-undo.*?Spots saved for 2 services\.#s')
        ->toContain(route('roster.service-spots.undo'))
        ->not->toContain('data-board-status')
        ->and(substr_count($html, 'is-saved"'))->toBe(2);

    $this->post(route('roster.service-spots.undo'), ['week' => '2026-12-07'])
        ->assertRedirect($this->boardUrl)
        ->assertSessionHas('status', 'Done. The spots are back to how they were.');
    expect(ServiceDutySlot::count())->toBe(0);

    $this->post(route('roster.service-spots.undo'), ['week' => '2026-12-07'])
        ->assertRedirect($this->boardUrl)
        ->assertSessionHas('error', 'There is nothing to undo anymore. Use Edit spots to change them.');
});

test('one service is named in the message, also when its spots are removed', function () {
    $this->actingAs($this->admin)->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 2]))
        ->assertSessionHas('status', 'Spots saved for Revival Night.');

    $this->post(route('roster.service-spots.store'), ['week' => '2026-12-07', 'service_id' => $this->revival->id])
        ->assertSessionHas('status', 'Spots removed from Revival Night.');
    expect(ServiceDutySlot::count())->toBe(0);
});

test('undo only touches the last change of this session and refuses after a later change', function () {
    $this->actingAs($this->admin)->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 2]));
    $this->revival->dutySlots()->update(['quantity' => 5]);

    $this->post(route('roster.service-spots.undo'), ['week' => '2026-12-07', 'service_id' => $this->sunday->id])
        ->assertSessionHas('error', 'These spots were changed again, so they can no longer be undone. Use Edit spots.');
    expect($this->revival->dutySlots()->value('quantity'))->toBe(5);
});

test('guests log in first and members are refused', function () {
    foreach (['store' => spotsPost($this->revival, [$this->role->id => 1]), 'undo' => []] as $action => $data) {
        $this->post(route("roster.service-spots.$action"), $data)->assertRedirect(route('login'));
    }

    $member = User::factory()->member($this->branch)->create();
    foreach (['store' => spotsPost($this->revival, [$this->role->id => 1]), 'undo' => []] as $action => $data) {
        $this->actingAs($member)->post(route("roster.service-spots.$action"), $data)->assertForbidden();
    }

    expect(ServiceDutySlot::count())->toBe(0);
});

test('a branch-admin cannot reach another branch by branch, service or role', function () {
    $this->actingAs($this->admin)->from($this->boardUrl);

    $this->post(route('roster.service-spots.store'), spotsPost($this->foreign, [$this->foreignRole->id => 1], ['branch' => $this->other->id]))->assertForbidden();
    $this->post(route('roster.service-spots.store'), spotsPost($this->foreign, [$this->role->id => 1]))->assertForbidden();
    $this->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 1], ['also_for' => [$this->foreign->id]]))->assertForbidden();
    $this->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 1, $this->foreignRole->id => 1]))->assertSessionHasErrors('slots');

    expect(ServiceDutySlot::count())->toBe(0);
});

test('a super-admin saves in the branch on the board and stays there', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->post(route('roster.service-spots.store'), spotsPost($this->foreign, [$this->foreignRole->id => 1], ['branch' => $this->other->id, 'branch_id' => $this->branch->id]))
        ->assertRedirect(route('roster.board', ['week' => '2026-12-07', 'branch' => $this->other->id]).'#service-'.$this->foreign->id);

    expect($this->foreign->dutySlots()->value('quantity'))->toBe(1);
});

test('a mistake reopens the sheet with the old answers and the message at its question', function () {
    $this->sunday->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $this->actingAs($this->admin)->from($this->boardUrl)
        ->post(route('roster.service-spots.store'), spotsPost($this->revival, [$this->role->id => 21], ['also_for' => [$this->sunday->id]]))
        ->assertRedirect($this->boardUrl);

    $html = $this->get($this->boardUrl)->assertOk()->getContent();
    expect($html)->toMatch('#data-spots-sheet[^>]*show\(\)#')
        ->toMatch('#id="spots-slots-error"[^>]*>\s*Each role can have 1 to 20 people\.#')
        ->toMatch('#id="spots-also-error"[^>]*>\s*Sunday Service already got spots\. Nothing was saved\.#')
        ->and(spotsJs($html))->toContain('"old":{"service_id":'.$this->revival->id.',"slots":{"'.$this->role->id.'":21},"also_for":['.$this->sunday->id.']}');
    expect(ServiceDutySlot::count())->toBe(1);
});

test('a mistake is still shown when the sheet cannot reopen', function () {
    $this->actingAs($this->admin)->from($this->boardUrl)
        ->post(route('roster.service-spots.store'), ['week' => '2026-12-07', 'service_spots' => '1', 'service_id' => 999999]);

    $this->get($this->boardUrl)->assertOk()
        ->assertSee('class="rx-flash is-error"', false)
        ->assertSee('This service is no longer in your regular services. Pick another one.')
        ->assertDontSee('show();', false);
});

test('wrong kinds of answers are caught in plain words', function () {
    $this->actingAs($this->admin)->from($this->boardUrl)
        ->post(route('roster.service-spots.store'), ['service_id' => 'x', 'slots' => [$this->role->id => 'many'], 'also_for' => 'all'])
        ->assertSessionHasErrors([
            'service_id' => 'This service is no longer in your regular services. Pick another one.',
            'slots.'.$this->role->id => 'Each role can have 1 to 20 people.',
            'also_for',
        ]);
});

test('the empty week offers Add spots or Edit spots per service', function () {
    $this->sunday->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 3]);

    $html = $this->actingAs($this->admin)->get($this->boardUrl)->assertOk()
        ->assertSeeText('1 service needs spots before you can add people.')
        ->getContent();

    expect($html)->toMatch('#id="service-'.$this->revival->id.'".*?7:00 PM · No spots</small>.*?aria-label="Add spots: Revival Night, Tue 7:00 PM".*?\+ Add spots#s')
        ->toMatch('#id="service-'.$this->sunday->id.'".*?5:30 AM · 3 spots</small>\s*<small>Sound 3</small>.*?aria-label="Edit spots: Sunday Service, Sun 5:30 AM".*?Edit spots#s')
        ->toContain('data-spots-form')
        ->not->toContain('Beta Night');

    $this->revival->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);
    $this->get($this->boardUrl)->assertSeeText('Every service has spots.');
});

test('a week with events has no spots sheet', function () {
    Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => CarbonImmutable::parse('2026-12-08 19:00', 'Asia/Manila'), 'ends_at' => CarbonImmutable::parse('2026-12-08 21:00', 'Asia/Manila')])
        ->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $this->actingAs($this->admin)->get($this->boardUrl)->assertOk()->assertDontSee('data-spots-form', false);
});

test('both routes are throttled', function () {
    foreach (['store', 'undo'] as $action) {
        expect(Route::getRoutes()->getByName("roster.service-spots.$action")->gatherMiddleware())->toContain('throttle:30,1', 'auth', 'verified');
    }
});
