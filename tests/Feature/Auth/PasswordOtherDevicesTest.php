<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Models\Branch;
use App\Models\User;
use App\Support\KeptSessions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** The session another device would hold: the fingerprint of the password it signed in with. */
function otherDeviceSession(User $user): array
{
    return ['password_hash_web' => Auth::guard()->hashPasswordForCookie($user->getAuthPassword())];
}

function changePassword(User $user, ?string $choice, string $new = 'new-password-123', string $current = 'password'): void
{
    test()->actingAs($user)->from('/profile')->put('/password', array_filter([
        'current_password' => $current,
        'password' => $new,
        'password_confirmation' => $new,
        'other_devices' => $choice,
    ]))->assertSessionHasNoErrors()->assertRedirect('/profile');
}

test('the password form offers both choices, signing out other devices by default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('data-password-other-devices', false)
        ->assertSee('Sign out my other devices')
        ->assertSee('Keep me signed in on my other devices');
});

test('without a choice other devices are signed out, as before', function () {
    $user = User::factory()->create(['remember_token' => 'old-token']);
    $old = otherDeviceSession($user);

    changePassword($user, null);

    expect($user->refresh()->remember_token)->not->toBe('old-token');
    expect(KeptSessions::for($user))->toBe([]);

    Auth::forgetGuards();
    $this->actingAs($user->refresh())->withSession($old)->get('/dashboard')->assertRedirect(route('login'));
});

test('sign out other devices signs out a device that used the old password', function () {
    $user = User::factory()->create();
    $old = otherDeviceSession($user);

    changePassword($user, PasswordController::SIGN_OUT_OTHERS);

    Auth::forgetGuards();
    $this->actingAs($user->refresh())->withSession($old)->get('/dashboard')->assertRedirect(route('login'));
});

test('stay signed in keeps a device that used the old password signed in', function () {
    $user = User::factory()->create(['remember_token' => 'old-token']);
    $old = otherDeviceSession($user);

    changePassword($user, PasswordController::STAY_SIGNED_IN);

    $user->refresh();
    expect(Hash::check('new-password-123', $user->password))->toBeTrue()
        ->and($user->remember_token)->toBe('old-token');
    $this->assertAuthenticatedAs($user);

    Auth::forgetGuards();
    $this->actingAs($user)->withSession($old)->get('/dashboard')->assertOk();
});

test('stay signed in shows its own saved message', function () {
    $user = User::factory()->create();

    changePassword($user, PasswordController::STAY_SIGNED_IN);

    $this->actingAs($user->refresh())->get('/profile')->assertSee('Your other devices stay signed in.');
});

test('a later change that signs out other devices drops the kept ones too', function () {
    $user = User::factory()->create();
    $old = otherDeviceSession($user);

    changePassword($user, PasswordController::STAY_SIGNED_IN);
    changePassword($user->refresh(), PasswordController::SIGN_OUT_OTHERS, 'another-password-456', 'new-password-123');

    expect(KeptSessions::for($user))->toBe([]);

    Auth::forgetGuards();
    $this->actingAs($user->refresh())->withSession($old)->get('/dashboard')->assertRedirect(route('login'));
});

test('a password set any other way also drops the kept devices', function () {
    $user = User::factory()->create();

    changePassword($user, PasswordController::STAY_SIGNED_IN);
    expect(KeptSessions::for($user))->not->toBe([]);

    $user->refresh()->forceFill(['password' => Hash::make('admin-set-789')])->save();

    expect(KeptSessions::for($user))->toBe([]);
});

test('an unknown choice is refused', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/profile')->put('/password', [
        'current_password' => 'password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
        'other_devices' => 'everything',
    ])->assertSessionHasErrorsIn('updatePassword', 'other_devices');

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('the admin panel also keeps a kept device signed in', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $old = otherDeviceSession($admin);

    changePassword($admin, PasswordController::STAY_SIGNED_IN);

    Auth::forgetGuards();
    $this->actingAs($admin->refresh())->withSession($old)->get(route('filament.admin.pages.overview'))->assertOk();
});
