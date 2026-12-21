<?php

use App\Models\User;
use App\Support\Walkthrough;
use Spatie\Permission\Models\Role;
use Symfony\Component\Process\Process;

require_once __DIR__.'/../../Support/duty-alarm.php';

/** The member walkthrough (components/walkthrough, resources/js/walkthrough.js): a home tour and a Settings tour, once each. */
test('a new member gets the home tour on their home page, set to start by itself', function () {
    $member = alarmMember();

    $this->actingAs($member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-walkthrough="home"', false)
        ->assertSee('data-autostart="1"', false)
        ->assertSee(route('walkthrough.done', 'home'), false)
        ->assertSee('data-tour="tiles"', false);
});

test('after finishing or skipping, the tour stays on the page but no longer starts by itself', function () {
    $member = alarmMember();

    $this->actingAs($member)->postJson(route('walkthrough.done', 'home'))->assertOk()->assertJson(['done' => true]);
    $this->actingAs($member)->postJson(route('walkthrough.done', 'home'))->assertOk();

    expect($member->fresh()->tours_done)->toBe(['home']);
    $this->actingAs($member)->get(route('dashboard'))->assertOk()->assertSee('data-autostart="0"', false);
    $this->actingAs($member)->get(route('dashboard', ['tour' => 'home']))->assertOk()->assertSee('data-autostart="1"', false);
});

test('Settings has its own tour, marks every section, and offers both tours again', function () {
    $member = alarmMember(['tours_done' => ['home']]);

    $this->actingAs($member)->get(route('settings.edit'))->assertOk()
        ->assertSee('data-walkthrough="settings"', false)
        ->assertSee('data-autostart="1"', false)
        ->assertSee('data-settings-tour', false)
        ->assertSee(route('dashboard', ['tour' => 'home']), false)
        ->assertSee(route('settings.edit', ['tour' => 'settings']), false)
        ->assertSee('data-tour="language"', false)
        ->assertSee('data-tour="appearance"', false)
        ->assertSee('data-tour="account"', false)
        ->assertSee('data-tour="emails"', false);
});

test('every step has words, and the home tour ends with a way into the Settings tour', function () {
    foreach (Walkthrough::TOURS as $tour) {
        foreach (Walkthrough::steps($tour) as $step) {
            expect($step['title'])->not->toStartWith('walkthrough.')->and($step['body'])->not->toStartWith('walkthrough.');
        }
    }

    $last = collect(Walkthrough::steps('home'))->last();
    expect($last['action']['url'])->toBe(route('settings.edit', ['tour' => 'settings']));
});

test('admins and guests never get a tour, and an unknown tour is not found', function () {
    Role::findOrCreate('super-admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    expect(Walkthrough::isFor($admin))->toBeFalse()->and(Walkthrough::isFor(null))->toBeFalse();
    $this->post(route('walkthrough.done', 'home'))->assertRedirect();
    $this->actingAs(alarmMember())->post('/walkthrough/admin/done')->assertNotFound();
});

test('the card placement rules hold (node)', function () {
    $node = new Process(['node', '--test', base_path('tests/js/walkthrough.test.mjs')]);
    $node->run();
    if ($node->getExitCode() === 127 || str_contains($node->getErrorOutput(), 'not recognized')) {
        $this->markTestSkipped('node is not installed');
    }

    expect($node->isSuccessful())->toBeTrue($node->getOutput().$node->getErrorOutput());
});
