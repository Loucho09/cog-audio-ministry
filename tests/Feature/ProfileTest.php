<?php

use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    Notification::fake();
    $user = User::factory()->create();
    $oldEmail = $user->email;

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'current_password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    // The name saves at once; the new email waits for its confirm link (EmailChangeTest).
    $this->assertSame('Test User', $user->name);
    $this->assertSame($oldEmail, $user->email);
    $this->assertSame('test@example.com', $user->pending_email);
    $this->assertNotNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('changing the email requires the current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/profile')
        ->patch('/profile', ['name' => 'X', 'email' => 'new@example.com'])
        ->assertSessionHasErrors('current_password');

    $this->actingAs($user)->from('/profile')
        ->patch('/profile', ['name' => 'X', 'email' => 'new@example.com', 'current_password' => 'wrong'])
        ->assertSessionHasErrors('current_password');

    expect($user->fresh()->email)->not->toBe('new@example.com');
});

test('a name-only change needs no password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', ['name' => 'Only Name', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Only Name');
});

test('a member can delete their account and their role rows go too', function () {
    $branch = Branch::factory()->create();
    $user = User::factory()->member($branch)->create();
    $id = $user->id;

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($id))->toBeNull()
        ->and(DB::table('model_has_roles')->where('model_id', $id)->count())->toBe(0);
});

test('admins cannot delete their own account and do not see the section', function (string $role) {
    $branch = Branch::factory()->create();
    $user = match ($role) {
        'super-admin' => User::factory()->superAdmin()->create(),
        'branch-admin' => User::factory()->branchAdmin($branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($branch)->create(),
    };

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertForbidden();

    expect($user->fresh())->not->toBeNull();

    $this->actingAs($user)->get('/profile')->assertOk()->assertDontSee('confirm-user-deletion');
})->with(['super-admin', 'branch-admin', 'branch-admin']);

test('a member with duty history gets a friendly refusal instead of an error', function () {
    $user = User::factory()->create();
    DutyAssignment::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('userDeletion', ['password']);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
});

// Navy panel on Profile: brain/Features/members-premium-look.md.
test('profile leads with the navy panel and show the role in plain words', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($user)->get('/profile')->assertOk()
        ->assertSee('<section data-enter data-profile-header aria-labelledby="account-summary-heading" class="ov-card mh-navy ac-me">', false)
        ->assertDontSee('data-card="app"', false)
        ->assertSeeInOrder(['data-role-chip', 'Member'], false);
});

// V14 mix (brain/Decisions/app-redesign-v14-mix.md) replaced the console radius on this page with the app card.
test('the notifications page uses the Platinum line card', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($user)->get('/notifications')->assertOk()
        ->assertSee('data-empty="all"', false)
        ->assertSee('ov-card mh-state', false)
        ->assertDontSee('data-card="app"', false);
});

test('member pages and the sign-in page use only the console radius', function (string $path, bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(User::factory()->member(Branch::factory()->create())->create());
    }

    $this->get($path)->assertOk()
        ->assertDontSee('rounded-2xl', false)
        ->assertDontSee('rounded-xl', false)
        ->assertDontSee('rounded-md', false);
})->with([
    'profile' => ['/profile', true],
    'notifications' => ['/notifications', true],
    'login' => ['/login', false],
]);

test('profile uses plain words instead of the starter-kit copy', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/profile')->assertOk()
        ->assertSee('Your details')
        ->assertSee('Change password')
        ->assertSee('Delete my account')
        ->assertSee('new duties, covers, reminders')
        ->assertDontSee('Profile Information')
        ->assertDontSee('resources and data')
        ->assertDontSee('assignments, swaps');
});

test('a link to one part of the profile opens its form, but not right after saving it', function () {
    $user = User::factory()->create();
    $opens = fn (string $hash) => "location.hash === '#{$hash}'";

    $this->actingAs($user)->get(route('profile.edit'))
        ->assertSee($opens('photo'), false)->assertSee($opens('contact'), false)->assertSee($opens('facebook'), false);

    $this->withSession(['status' => 'photo-updated', 'phone_status' => 'saved', 'facebook_status' => 'saved'])->get(route('profile.edit'))
        ->assertDontSee($opens('photo'), false)->assertDontSee($opens('contact'), false)->assertDontSee($opens('facebook'), false);
});
