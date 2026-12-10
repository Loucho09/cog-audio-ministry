<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
});

function settingsUser(string $role): User
{
    $branch = test()->branch;

    return match ($role) {
        'member' => User::factory()->member($branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };
}

test('guest is sent to login', function () {
    $this->get('/settings')->assertRedirect(route('login'));
    $this->patch('/settings', ['theme' => 'dark'])->assertRedirect(route('login'));
});

test('each role opens settings and saves every section', function (string $role) {
    $user = settingsUser($role);

    $this->actingAs($user)->get('/settings')
        ->assertOk()
        ->assertSee('Settings')
        ->assertSee('Used for the app and the emails we send you.')
        ->assertSee('Same as my device')
        ->assertSee('Cover requests')
        ->assertSee(route('profile.edit'));

    $this->patch('/settings', ['locale' => 'tl'])->assertRedirect(route('settings.edit'))->assertSessionHas('status', 'settings-saved');
    $this->patch('/settings', ['theme' => 'dark'])->assertSessionHasNoErrors();
    $this->patch('/settings', ['emails' => ['duty' => '1', 'swaps' => '0', 'reminders' => '1', 'announcements' => '0']])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->locale)->toBe('tl')
        ->and($user->theme)->toBe('dark')
        ->and($user->notification_prefs)->toBe(['duty' => true, 'swaps' => false, 'reminders' => true, 'announcements' => false]);
})->with(['member', 'branch-admin', 'super-admin']);

test('the full form saves in one go', function () {
    $user = settingsUser('member');

    $this->actingAs($user)->patch('/settings', [
        'locale' => 'en',
        'theme' => 'light',
        'emails' => ['duty' => '0', 'swaps' => '1', 'reminders' => '1', 'announcements' => '1'],
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->theme)->toBe('light')
        ->and($user->fresh()->notification_prefs['duty'])->toBeFalse();
});

test('bad values are rejected', function (array $input, string $field) {
    $user = settingsUser('member');

    $this->actingAs($user)->from('/settings')->patch('/settings', $input)
        ->assertSessionHasErrors($field)
        ->assertRedirect('/settings');

    expect($user->fresh()->locale)->toBe('en');
})->with([
    'locale' => [['locale' => 'fr'], 'locale'],
    'theme' => [['theme' => 'neon'], 'theme'],
    'email type' => [['emails' => ['marketing' => '0']], 'emails'],
]);

test('role, branch and admin flags posted to settings are ignored', function () {
    $user = settingsUser('member');
    $other = Branch::factory()->create();

    $this->actingAs($user)->patch('/settings', [
        'theme' => 'dark',
        'role' => 'super-admin',
        'roles' => ['super-admin'],
        'branch_id' => $other->id,
        'is_admin' => '1',
        'email' => 'changed@example.com',
    ])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->theme)->toBe('dark')
        ->and($user->branch_id)->toBe($this->branch->id)
        ->and($user->getRoleNames()->all())->toBe(['member'])
        ->and($user->email)->not->toBe('changed@example.com');
});

test('user A cannot change user B', function () {
    $a = settingsUser('member');
    $b = settingsUser('member');

    $this->actingAs($a)->patch('/settings', ['theme' => 'dark', 'user_id' => $b->id, 'id' => $b->id])->assertSessionHasNoErrors();

    expect($a->fresh()->theme)->toBe('dark')
        ->and($b->fresh()->theme)->toBe('system');

    $this->patch('/settings/'.$b->id, ['theme' => 'light'])->assertNotFound();
    expect($b->fresh()->theme)->toBe('system');
});

test('the theme toggle saves as json', function () {
    $user = settingsUser('member');

    $this->actingAs($user)->patchJson('/settings', ['theme' => 'dark'])
        ->assertOk()
        ->assertExactJson(['theme' => 'dark']);

    expect($user->fresh()->theme)->toBe('dark');
});

test('settings shows a note when all emails are off in the profile', function () {
    $user = settingsUser('member');
    $user->forceFill(['email_notifications' => false])->save();

    $this->actingAs($user)->get('/settings')->assertSee('data-emails-master-off', false);
});

test('with every email off in the profile, the switches are disabled and saving keeps them', function () {
    $user = settingsUser('member');
    $user->forceFill(['email_notifications' => false, 'notification_prefs' => ['duty' => false]])->save();

    $this->actingAs($user)->get('/settings')
        ->assertSee('data-emails-locked', false)
        ->assertDontSee('name="emails[duty]"', false)
        ->assertSee('aria-describedby="emails_duty-desc emails-master-off-note"', false);

    // The page then posts no emails[...] keys, so the saved choices stay as they were.
    $this->patch('/settings', ['theme' => 'dark'])->assertSessionHasNoErrors();
    expect($user->fresh()->notification_prefs['duty'])->toBeFalse();
});

test('the reminders hint uses the configured hours', function () {
    config(['ministry.reminders.soon_hours' => 3]);

    $this->actingAs(settingsUser('member'))->get('/settings')->assertSee('The day before and 3 hours before your duty');
});
