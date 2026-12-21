<?php

use App\Models\Branch;
use App\Models\ChurchArrival;
use Symfony\Component\Process\Process;

require_once __DIR__.'/../../Support/duty-alarm.php';

/** The website's arrival welcome (components/arrival-check, resources/js/arrival-check.js) for the iPhone home-screen app. */
function webChurch(array $with = []): Branch
{
    return Branch::factory()->create(['latitude' => 14.3295571, 'longitude' => 120.9408217, 'arrival_alerts_on' => true, ...$with]);
}

test('a member with alerts on gets the church areas on their pages, and never a location of theirs', function () {
    $church = webChurch(['arrival_radius' => 50]);
    $member = alarmMember(['arrival_alerts' => true]);

    $page = $this->actingAs($member)->get(route('settings.edit'))->assertOk()
        ->assertSee('data-arrival-check', false)
        ->assertSee('data-arrival-locate', false)
        ->assertSee(route('arrival.web'), false)
        ->assertSee('android-app://'.config('ministry.android.package'), false);

    expect($page->getContent())->toContain('"id":'.$church->id)->toContain('"radius":50');
});

test('with alerts off, or no church open for welcomes, nothing is on the page', function () {
    webChurch(['arrival_alerts_on' => false]);

    $this->actingAs(alarmMember(['arrival_alerts' => true]))->get(route('settings.edit'))->assertOk()->assertDontSee('data-arrival-check', false);

    webChurch();
    $this->actingAs(alarmMember())->get(route('settings.edit'))->assertOk()
        ->assertDontSee('data-arrival-check', false)
        ->assertDontSee('data-arrival-locate', false);
});

test('the site welcomes once per cooldown, shared with the apps', function () {
    $church = webChurch(['arrival_title' => 'Welcome home', 'arrival_message' => 'Glad you came.', 'arrival_link' => '/schedule']);
    $member = alarmMember(['arrival_alerts' => true]);

    $this->actingAs($member)->postJson(route('arrival.web'), ['church' => $church->id])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertExactJson(['show' => true, 'title' => 'Welcome home', 'message' => 'Glad you came.', 'link' => url('/schedule')]);
    $this->postJson(route('arrival.web'), ['church' => $church->id])->assertExactJson(['show' => false]);

    // The Android app asking for the same arrival gets nothing either.
    $this->post('/app/arrivals', ['church' => $church->id], ['Authorization' => 'Bearer '.connectPhone($member)])->assertExactJson(['show' => false]);
    expect(ChurchArrival::count())->toBe(1);
});

test('alerts off, a closed church or junk gets no welcome', function () {
    $closed = webChurch(['arrival_alerts_on' => false]);
    $open = webChurch();

    $this->actingAs(alarmMember())->postJson(route('arrival.web'), ['church' => $open->id])->assertExactJson(['show' => false]);

    $this->actingAs(alarmMember(['arrival_alerts' => true]));
    foreach ([$closed->id, 999999, 'abc', null, ['x']] as $church) {
        $this->postJson(route('arrival.web'), ['church' => $church])->assertOk()->assertExactJson(['show' => false]);
    }
    expect(ChurchArrival::count())->toBe(0);
});

test('guests are sent to log in and nothing is saved', function () {
    $this->postJson(route('arrival.web'), ['church' => webChurch()->id])->assertUnauthorized();
    $this->post(route('arrival.web'), ['church' => webChurch()->id])->assertRedirect(route('login'));
    expect(ChurchArrival::count())->toBe(0);
});

test('the page script finds the right church and leaves the apps alone', function () {
    $node = new Process(['node', '--test', base_path('tests/js/arrival-check.test.mjs')]);
    $node->run();
    if ($node->getExitCode() === 127 || str_contains($node->getErrorOutput(), 'not recognized')) {
        $this->markTestSkipped('Node is not installed here.');
    }

    expect($node->isSuccessful())->toBeTrue($node->getOutput().$node->getErrorOutput());
});
