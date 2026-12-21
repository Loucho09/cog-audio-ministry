<?php

use App\Enums\TrainingLevel;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;

// V14 S4c (brain/Decisions/app-redesign-v14-mix.md): profile, settings and change password in the app look.

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create(['name' => 'Trece']);
});

test('the profile header shows the name, branch and role chips for each role', function (string $role, string $chip) {
    $user = match ($role) {
        'member' => User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']),
        'branch-admin' => User::factory()->branchAdmin($this->branch)->create(['name' => 'Ana Cruz']),
        'super-admin' => User::factory()->superAdmin()->create(['name' => 'Ana Cruz', 'branch_id' => $this->branch->id]),
    };

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertSee('data-profile-header', false)
        ->assertSee('Ana Cruz')
        ->assertSee('>AC<', false)
        ->assertSeeInOrder(['data-profile-branch', 'Trece'], false)
        ->assertSeeInOrder(['data-role-chip', $chip], false);
})->with([
    'member' => ['member', 'Member'],
    'branch-admin' => ['branch-admin', 'Branch Admin'],
    'super-admin' => ['super-admin', 'Super Admin'],
]);

test('guests cannot open profile, settings or change password', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/profile', '/settings', '/change-password']);

test('the profile lists only the member own skills as chips', function () {
    $user = User::factory()->member($this->branch)->create();
    $other = User::factory()->member(Branch::factory()->create())->create();
    $foh = Skill::factory()->create(['name' => 'Front of house']);
    $stream = Skill::factory()->create(['name' => 'Livestream desk']);

    TrainingRecord::factory()->create(['user_id' => $user->id, 'branch_id' => $this->branch->id, 'skill_id' => $foh->id, 'level' => TrainingLevel::Solo]);
    TrainingRecord::factory()->create(['user_id' => $other->id, 'branch_id' => $other->branch_id, 'skill_id' => $stream->id]);

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertSee('data-skill-chips', false)
        ->assertSee('Front of house')
        ->assertSee('Can do alone')
        ->assertDontSee('Livestream desk');
});

test('the profile shows what to expect when no training is recorded', function () {
    $this->actingAs(User::factory()->member($this->branch)->create())->get('/profile')->assertOk()
        ->assertDontSee('data-skill-chips', false)
        ->assertSee('No training recorded yet.');
});

test('the profile email switch is a toggle row that still saves on and off', function () {
    $user = User::factory()->member($this->branch)->create(['email_notifications' => true]);

    $html = $this->actingAs($user)->get('/profile')->assertOk()->getContent();
    expect($html)->toMatch('/<input\s+type="checkbox"\s+role="switch"\s+id="email_notifications"\s+name="email_notifications"\s+value="1"/')
        ->and($html)->not->toContain('<input type="hidden" name="email_notifications"');

    $this->patch(route('profile.notifications.update'))->assertSessionHasNoErrors();
    expect($user->fresh()->email_notifications)->toBeFalse();

    $this->patch(route('profile.notifications.update'), ['email_notifications' => '1'])->assertSessionHasNoErrors();
    expect($user->fresh()->email_notifications)->toBeTrue();
});

test('settings email rows are switches with the same field names and a hidden off value', function () {
    $user = User::factory()->member($this->branch)->create();

    $html = $this->actingAs($user)->get('/settings')->assertOk()->getContent();

    foreach (['duty', 'swaps', 'reminders', 'announcements'] as $type) {
        expect($html)->toContain('<input type="hidden" name="emails['.$type.']" value="0">')
            ->and($html)->toMatch('/role="switch"\s+id="emails_'.$type.'"\s+name="emails\['.$type.'\]"\s+value="1"/');
    }
    expect(substr_count($html, 'data-toggle-row'))->toBe(4)
        ->and($html)->toContain('type="radio" name="theme"')
        ->and($html)->toContain('type="radio" name="locale"')
        ->and($html)->toContain('data-sticky-save');
});

test('posting the settings form as the page sends it still saves', function (string $role) {
    $user = $role === 'branch-admin'
        ? User::factory()->branchAdmin($this->branch)->create()
        : User::factory()->member($this->branch)->create();

    // Switch off = only the hidden 0; switch on = hidden 0 then 1 (PHP keeps the last).
    $this->actingAs($user)->patch('/settings', [
        'locale' => 'en',
        'theme' => 'dark',
        'emails' => ['duty' => '1', 'swaps' => '0', 'reminders' => '1', 'announcements' => '0'],
    ])->assertRedirect(route('settings.edit'))->assertSessionHasNoErrors();

    $this->get('/settings')->assertSee('Settings saved.');
    expect($user->fresh()->theme)->toBe('dark')
        ->and($user->fresh()->notification_prefs)->toBe(['duty' => true, 'swaps' => false, 'reminders' => true, 'announcements' => false]);
})->with(['member', 'branch-admin']);

test('settings ignore a role or branch sneaked into the form', function () {
    $user = User::factory()->member($this->branch)->create();
    $other = Branch::factory()->create();

    $this->actingAs($user)->patch('/settings', ['theme' => 'light', 'branch_id' => $other->id, 'role' => 'super-admin', 'is_admin' => 1]);

    expect($user->fresh()->branch_id)->toBe($this->branch->id)
        ->and($user->fresh()->hasRole('super-admin'))->toBeFalse()
        ->and($user->fresh()->theme)->toBe('light');
});

test('the change password page renders the strength hint and the sticky save', function () {
    $user = User::factory()->member($this->branch)->create([
        'password' => Hash::make('temp-Pass-123'),
        'must_change_password' => true,
    ]);

    // Since the recovery-email feature the forced change lives on the "Secure your account" page.
    $this->actingAs($user)->get('/change-password')->assertRedirect(route('security.setup'));
    $this->get(route('security.setup'))->assertOk()
        ->assertSee('data-password-strength', false)
        ->assertSee('id="password-strength-text"', false)
        ->assertSee('aria-live="polite"', false)
        ->assertSee('data-sticky-save', false)
        ->assertSee('Save my password')
        ->assertSee('name="password"', false);
});

test('change password still redirects to the profile when no change is forced', function () {
    $this->actingAs(User::factory()->member($this->branch)->create())
        ->get('/change-password')->assertRedirect(route('profile.edit'));
});
