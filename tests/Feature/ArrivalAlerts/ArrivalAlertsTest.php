<?php

use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Models\Branch;
use App\Models\ChurchArrival;
use App\Models\User;
use App\Services\ArrivalAlerts;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/duty-alarm.php';

function arrivalKey(User $user): array
{
    return ['Authorization' => 'Bearer '.connectPhone($user)];
}

function arrivalChurch(array $with = []): Branch
{
    return Branch::factory()->create(['latitude' => 14.3295571, 'longitude' => 120.9408217, 'arrival_alerts_on' => true, ...$with]);
}

test('a member who turned alerts on gets the churches to watch, and nothing else', function () {
    $church = arrivalChurch(['arrival_radius' => 50]);
    arrivalChurch(['arrival_alerts_on' => false]);
    Branch::factory()->create(['arrival_alerts_on' => true]); // no map pin
    $member = alarmMember(['arrival_alerts' => true]);

    $response = $this->get('/app/arrival-areas', arrivalKey($member))->assertOk();

    expect($response->json())->toBe(['on' => true, 'areas' => [['id' => $church->id, 'latitude' => 14.3295571, 'longitude' => 120.9408217, 'radius' => 50]]])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([]);
});

test('a member who did not turn alerts on gets no churches and no welcome', function () {
    $church = arrivalChurch();
    $headers = arrivalKey(alarmMember());

    $this->get('/app/arrival-areas', $headers)->assertExactJson(['on' => false, 'areas' => []]);
    $this->post('/app/arrivals', ['church' => $church->id], $headers)->assertExactJson(['show' => false]);
    expect(ChurchArrival::count())->toBe(0);
});

test('one welcome per church in its cooldown, also when the phone asks twice', function () {
    $church = arrivalChurch(['arrival_cooldown_hours' => 6, 'arrival_title' => 'Welcome home', 'arrival_message' => 'Glad you came.', 'arrival_link' => '/schedule']);
    $headers = arrivalKey(alarmMember(['arrival_alerts' => true]));

    $this->post('/app/arrivals', ['church' => $church->id], $headers)
        ->assertExactJson(['show' => true, 'title' => 'Welcome home', 'message' => 'Glad you came.', 'link' => url('/schedule')]);
    $this->post('/app/arrivals', ['church' => $church->id], $headers)->assertExactJson(['show' => false]);

    $this->travel(7)->hours();
    $this->post('/app/arrivals', ['church' => $church->id], $headers)->assertJsonPath('show', true);
    expect(ChurchArrival::count())->toBe(2);
});

test('blank copy falls back to a plain welcome with the church name, and an unsafe link is dropped', function () {
    $church = arrivalChurch(['name' => 'COG Trece', 'arrival_link' => 'javascript:alert(1)']);

    expect(ArrivalAlerts::welcome($church, 'en'))->toBe(['title' => 'Welcome to COG Trece', 'message' => __('arrival.default_message', [], 'en'), 'link' => null])
        ->and(ArrivalAlerts::isAllowedLink('https://example.org/x'))->toBeTrue()
        ->and(ArrivalAlerts::isAllowedLink('//evil.example'))->toBeFalse()
        ->and(ArrivalAlerts::isAllowedLink('http://example.org'))->toBeFalse();
});

test('a closed church, an unknown id or junk gets no welcome', function () {
    $closed = arrivalChurch(['arrival_alerts_on' => false]);
    $headers = arrivalKey(alarmMember(['arrival_alerts' => true]));

    foreach ([$closed->id, 999999, 'abc', null, ['x']] as $church) {
        $this->post('/app/arrivals', ['church' => $church], $headers)->assertOk()->assertExactJson(['show' => false]);
    }
});

test('an unknown phone key gets the same 401 as the duty alarm', function () {
    $this->get('/app/arrival-areas', ['Authorization' => 'Bearer nope'])->assertUnauthorized();
    $this->post('/app/arrivals', ['church' => arrivalChurch()->id], ['Authorization' => 'Bearer nope'])->assertUnauthorized();
    $this->actingAs(alarmMember(['arrival_alerts' => true]))->get('/app/arrival-areas')->assertUnauthorized();
});

test('the member turns alerts on and off in settings', function () {
    $member = alarmMember();

    $this->actingAs($member)->get(route('settings.edit'))->assertOk()->assertSee('data-settings-arrival', false)->assertSee(__('arrival.settings.turn_on'));
    $this->patch(route('settings.arrival.update'), ['on' => '1'])->assertRedirect(route('settings.edit').'#arrival');
    expect($member->fresh()->arrival_alerts)->toBeTrue();
    $this->get(route('settings.edit'))->assertSee(__('arrival.settings.saved_on'))->assertSee(__('arrival.settings.turn_off'));

    $this->patch(route('settings.arrival.update'), ['on' => '0']);
    expect($member->fresh()->arrival_alerts)->toBeFalse();
});

test('guests cannot change arrival alerts', function () {
    $this->patch(route('settings.arrival.update'), ['on' => '1'])->assertRedirect(route('login'));
});

test('a super-admin sets the welcome on a church, and a bad link is refused', function () {
    Filament::setCurrentPanel('admin');
    $church = Branch::factory()->create(['latitude' => 14.3, 'longitude' => 120.9]);
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditBranch::class, ['record' => $church->id])
        ->fillForm(['arrival_alerts_on' => true, 'arrival_radius' => 50, 'arrival_cooldown_hours' => 24, 'arrival_title' => 'Hi', 'arrival_link' => 'http://plain.example'])
        ->call('save')
        ->assertHasFormErrors(['arrival_link']);

    Livewire::test(EditBranch::class, ['record' => $church->id])
        ->fillForm(['arrival_alerts_on' => true, 'arrival_radius' => 50, 'arrival_cooldown_hours' => 24, 'arrival_title' => 'Hi', 'arrival_link' => '/schedule'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($church->fresh())->arrival_alerts_on->toBeTrue()->arrival_radius->toBe(50)->arrival_cooldown_hours->toBe(24);
});

test('arrival times older than 90 days are pruned', function () {
    $church = arrivalChurch();
    $member = alarmMember();
    ChurchArrival::create(['user_id' => $member->id, 'branch_id' => $church->id, 'arrived_at' => now()->subDays(91)]);
    ChurchArrival::create(['user_id' => $member->id, 'branch_id' => $church->id, 'arrived_at' => now()->subDays(5)]);

    $this->artisan('model:prune', ['--model' => [ChurchArrival::class]])->assertSuccessful();

    expect(ChurchArrival::count())->toBe(1);
});
