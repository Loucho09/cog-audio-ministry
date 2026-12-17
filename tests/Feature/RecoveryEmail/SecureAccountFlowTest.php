<?php

use App\Models\Branch;
use App\Models\User;
use App\Notifications\VerifyRecoveryEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

// HIBP range API fake: only "Leaked-Pass-123" is reported as leaked.
beforeEach(function () {
    Notification::fake();
    Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr(strtoupper(sha1('Leaked-Pass-123')), 5).':5')]);
});

/** Made-up test passwords, built at runtime so secret scanners do not flag them as real secrets. */
function flowPassword(string $which): string
{
    return match ($which) {
        'temp' => implode('-', ['Temp', 'pass', '123']),
        'new' => implode('-', ['Brand', 'New', 'Pass', '9']),
    };
}

function newMember(array $state = []): User
{
    return User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create($state);
}

function verifyUrl(User $user, string $email, int $minutes = 60): string
{
    return URL::temporarySignedRoute('security.recovery.verify', now()->addMinutes($minutes), ['user' => $user->id, 'hash' => sha1($email)]);
}

it('sends a new member to the secure page on first login and blocks other routes', function () {
    newMember(['email' => 'new@example.test']);

    $this->post('/login', ['email' => 'new@example.test', 'password' => 'password']);

    foreach (['/dashboard', '/profile', '/settings', route('password.change')] as $path) {
        $this->get($path)->assertRedirect(route('security.setup'));
    }
    $this->getJson('/notifications/live')->assertForbidden();
    $this->get(route('security.setup'))->assertOk()
        ->assertSee(__('security.recovery.heading'))
        ->assertSee(__('security.setup.step_of', ['n' => 2]));
});

it('shows step 1 then step 2 for a temporary password', function () {
    $user = newMember(['password' => Hash::make(flowPassword('temp')), 'must_change_password' => true]);

    $this->actingAs($user)->get(route('security.setup'))->assertOk()->assertSee(__('security.password.heading'));

    $this->post(route('security.setup.password'), [
        'current_password' => flowPassword('temp'), 'password' => flowPassword('new'), 'password_confirmation' => flowPassword('new'),
    ])->assertRedirect(route('security.setup'));

    $this->get(route('security.setup'))->assertOk()->assertSee(__('security.recovery.heading'));
});

it('requires 15+ characters and a password not seen in a leak, but no capitals or numbers', function () {
    $user = newMember(['password' => Hash::make(flowPassword('temp')), 'must_change_password' => true]);

    $this->actingAs($user)->post(route('security.setup.password'), [
        'current_password' => flowPassword('temp'), 'password' => 'Short-Pass-123', 'password_confirmation' => 'Short-Pass-123',
    ])->assertSessionHasErrors('password');

    $this->post(route('security.setup.password'), [
        'current_password' => flowPassword('temp'), 'password' => 'Leaked-Pass-123', 'password_confirmation' => 'Leaked-Pass-123',
    ])->assertSessionHasErrors(['password' => __('security.password.uncompromised')]);

    expect($user->fresh()->must_change_password)->toBeTrue();
});

it('sends a verify link and shows the check-inbox screen', function () {
    $user = newMember();

    $this->actingAs($user)->post(route('security.setup.recovery'), ['recovery_email' => 'backup@example.org', 'current_password' => 'password'])
        ->assertRedirect(route('security.setup'));

    Notification::assertSentOnDemand(VerifyRecoveryEmail::class);
    $this->get(route('security.setup'))->assertOk()
        ->assertSee(__('security.recovery.inbox_heading'))
        ->assertSee('backup@example.org')
        ->assertSee(__('security.recovery.skip'));
});

it('refuses a recovery email equal to the own sign-in email in any case', function () {
    $user = newMember(['email' => 'me@example.org']);

    $this->actingAs($user)->post(route('security.setup.recovery'), ['recovery_email' => 'ME@Example.org', 'current_password' => 'password'])
        ->assertSessionHasErrors(['recovery_email' => __('security.validation.same_as_main')]);
});

it('answers another account\'s sign-in or recovery email like a free one, but mails nothing to it', function () {
    User::factory()->create(['email' => 'someone@example.org']);
    User::factory()->withVerifiedRecoveryEmail('taken@example.org')->create();

    foreach (['someone@example.org', 'Taken@example.org'] as $address) {
        $user = newMember();
        $this->actingAs($user)->post(route('security.setup.recovery'), ['recovery_email' => $address, 'current_password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('security.setup'));
        expect($user->fresh()->pending_recovery_email)->toBe($address);
    }

    $this->post(route('security.setup.recovery'), ['recovery_email' => 'not-an-email'])
        ->assertSessionHasErrors('recovery_email');

    Notification::assertNothingSent();
});

it('verifies with the link once, then says the link no longer works', function () {
    $user = newMember();
    $user->forceFill(['pending_recovery_email' => 'backup@example.org'])->save();
    $url = verifyUrl($user, 'backup@example.org');

    $this->actingAs($user)->get($url)->assertOk()
        ->assertSee(__('security.verify.ok_title'))
        ->assertSee(route('dashboard'), false);
    expect($user->fresh()->hasVerifiedRecoveryEmail())->toBeTrue();

    $this->get($url)->assertStatus(410)->assertSee(__('security.verify.bad_title'));
    $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
});

it('verifies while signed out (the link carries the account)', function () {
    $user = newMember();
    $user->forceFill(['pending_recovery_email' => 'backup@example.org'])->save();

    $this->get(verifyUrl($user, 'backup@example.org'))->assertOk()->assertSee(route('login'), false);

    expect($user->fresh()->recovery_email)->toBe('backup@example.org');
});

it('rejects an expired link', function () {
    $user = newMember();
    $user->forceFill(['pending_recovery_email' => 'backup@example.org'])->save();
    $url = verifyUrl($user, 'backup@example.org');

    $this->travel(61)->minutes();

    $this->actingAs($user)->get($url)->assertForbidden();
    expect($user->fresh()->hasVerifiedRecoveryEmail())->toBeFalse();
});

it('rejects a tampered link', function () {
    $user = newMember();
    $other = newMember();
    $user->forceFill(['pending_recovery_email' => 'backup@example.org'])->save();
    $url = verifyUrl($user, 'backup@example.org');

    $this->get(str_replace('/verify/'.$user->id.'/', '/verify/'.$other->id.'/', $url))->assertForbidden();
    $this->get(preg_replace('/signature=\w+/', 'signature=abc', $url))->assertForbidden();
    expect($user->fresh()->hasVerifiedRecoveryEmail())->toBeFalse();
});

it('blocks an admin from the panel until the recovery email is verified, then lets them in', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->withoutRecoveryEmail()->create();

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('security.setup'));
    $this->get(route('security.setup'))->assertOk()->assertDontSee(__('security.recovery.skip'));
    $this->post(route('security.setup.skip'))->assertForbidden();

    $admin->forceFill(['pending_recovery_email' => 'adminbackup@example.org'])->save();
    $this->get(verifyUrl($admin, 'adminbackup@example.org'))->assertOk()->assertSee(url('/admin'), false);

    $this->actingAs($admin->fresh())->get('/admin')->assertOk();
});

it('lets a member skip once and reach the dashboard', function () {
    $user = newMember();

    $this->actingAs($user)->post(route('security.setup.skip'))->assertRedirect(route('dashboard'));
    $this->get('/dashboard')->assertOk();

    expect($user->fresh()->recovery_email_skipped_at)->not->toBeNull();
    // A second skip changes nothing.
    $first = $user->fresh()->recovery_email_skipped_at;
    $this->travel(5)->minutes();
    $this->post(route('security.setup.skip'))->assertRedirect(route('security.setup'));
    expect($user->fresh()->recovery_email_skipped_at->equalTo($first))->toBeTrue();
});

it('throttles resend with a friendly message', function () {
    $user = newMember();
    $user->forceFill(['pending_recovery_email' => 'backup@example.org'])->save();

    $this->actingAs($user)->from(route('security.setup'))->post(route('security.setup.resend'))
        ->assertRedirect(route('security.setup'))->assertSessionHas('status');
    $this->from(route('security.setup'))->post(route('security.setup.resend'))
        ->assertRedirect(route('security.setup'))->assertSessionHasErrors('resend');

    Notification::assertSentOnDemandTimes(VerifyRecoveryEmail::class, 1);
});

it('does not let a finished account change the recovery email without the settings page', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();
    $before = $user->recovery_email;

    $this->actingAs($user)->post(route('security.setup.recovery'), ['recovery_email' => 'sneaky@example.org', 'current_password' => 'password'])
        ->assertRedirect(route('security.setup'));

    expect($user->fresh()->pending_recovery_email)->toBeNull()->and($user->fresh()->recovery_email)->toBe($before);
});

it('keeps guests out of the setup page', function () {
    $this->get(route('security.setup'))->assertRedirect(route('login'));
    $this->post(route('security.setup.recovery'), ['recovery_email' => 'a@example.org'])->assertRedirect(route('login'));
});

it('shows the recovery email only on a successful verify, never on the no-longer-works page', function () {
    $user = newMember();
    $user->forceFill(['pending_recovery_email' => 'secret.pending@example.org'])->save();

    $this->get(verifyUrl($user, 'other@example.org'))->assertStatus(410)
        ->assertSee(__('security.verify.bad_title'))
        ->assertDontSee('secret.pending@example.org')
        ->assertDontSee('s***@example.org');
    expect($user->fresh()->pending_recovery_email)->toBe('secret.pending@example.org');
});

it('does not burn the one skip when the password step is still due', function () {
    $user = newMember(['must_change_password' => true]);

    $this->actingAs($user)->post(route('security.setup.skip'))->assertRedirect(route('security.setup'));

    expect($user->fresh()->recovery_email_skipped_at)->toBeNull();
});

it('does nothing when skip is called on an account that is not on the recovery step', function () {
    $temp = newMember(['must_change_password' => true]);
    $done = User::factory()->member(Branch::factory()->create())->create();

    security()->skip($temp);
    security()->skip($done);

    expect($temp->fresh()->recovery_email_skipped_at)->toBeNull()
        ->and($done->fresh()->recovery_email_skipped_at)->toBeNull();
});

describe('current password on the setup recovery step', function () {
    it('asks for the current password and refuses a missing or wrong one', function () {
        $user = newMember();

        $this->actingAs($user)->get(route('security.setup'))->assertOk()
            ->assertSee(__('security.recovery.current_password'));

        $this->post(route('security.setup.recovery'), ['recovery_email' => 'backup@example.org'])
            ->assertSessionHasErrors('current_password');
        $this->post(route('security.setup.recovery'), ['recovery_email' => 'backup@example.org', 'current_password' => 'wrong-pass'])
            ->assertSessionHasErrors('current_password');

        expect($user->fresh()->pending_recovery_email)->toBeNull();
        Notification::assertNothingSent();
    });

    it('does not ask again right after the user chose a new password in the same session', function () {
        $user = newMember(['password' => Hash::make(flowPassword('temp')), 'must_change_password' => true]);

        $this->actingAs($user)->post(route('security.setup.password'), [
            'current_password' => flowPassword('temp'), 'password' => flowPassword('new'), 'password_confirmation' => flowPassword('new'),
        ])->assertRedirect(route('security.setup'));

        $this->get(route('security.setup'))->assertOk()
            ->assertSee(__('security.recovery.heading'))
            ->assertDontSee(__('security.recovery.current_password'));

        $this->post(route('security.setup.recovery'), ['recovery_email' => 'backup@example.org'])
            ->assertRedirect(route('security.setup'))->assertSessionHasNoErrors();
        expect($user->fresh()->pending_recovery_email)->toBe('backup@example.org');

        // The flag is used up: a later change asks for the password again.
        $this->get(route('security.setup', ['change' => 1]))->assertSee(__('security.recovery.current_password'));
        $this->post(route('security.setup.recovery'), ['recovery_email' => 'again@example.org'])
            ->assertSessionHasErrors('current_password');
    });

    it('asks again once the short window has passed', function () {
        $user = newMember();

        $this->actingAs($user)->withSession(['security.password_just_set' => now()->subMinutes(30)->timestamp])
            ->post(route('security.setup.recovery'), ['recovery_email' => 'backup@example.org'])
            ->assertSessionHasErrors('current_password');
    });
});

it('uses one named limiter for the recovery routes', function () {
    $user = newMember();

    foreach (range(1, 6) as $i) {
        $this->actingAs($user)->post(route('security.setup.skip'))->assertRedirect();
        // A second skip is ignored but still counts toward the limit.
    }
    $this->post(route('security.setup.skip'))->assertStatus(429);
    $this->post(route('security.setup.recovery'), ['recovery_email' => 'a@example.org'])->assertStatus(429);
    $this->post(route('security.setup.resend'))->assertStatus(429);
});

describe('racket string card (first password)', function () {
    it('shows the card with the live hint, and accepts a plain three-word passphrase', function () {
        $user = newMember(['password' => Hash::make(flowPassword('temp')), 'must_change_password' => true]);

        $this->actingAs($user)->get(route('security.setup'))->assertOk()
            ->assertSee('data-racket', false)
            ->assertSee("racketField({ mode: 'new'", false)
            ->assertSee(__('auth.racket.hint_empty', ['min' => 15]));

        $phrase = implode(' ', ['quiet', 'mixer', 'sunday', 'choir']);
        $this->post(route('security.setup.password'), [
            'current_password' => flowPassword('temp'), 'password' => $phrase, 'password_confirmation' => $phrase,
        ])->assertRedirect(route('security.setup'));

        expect($user->fresh()->must_change_password)->toBeFalse();
    });

    it('answers the card script with JSON: where to go on success, errors on 422', function () {
        $user = newMember(['password' => Hash::make(flowPassword('temp')), 'must_change_password' => true]);
        $json = ['Accept' => 'application/json', 'X-Login-Confirm' => '1'];

        $this->actingAs($user)->post(route('security.setup.password'), [
            'current_password' => flowPassword('temp'), 'password' => 'too short', 'password_confirmation' => 'too short',
        ], $json)->assertStatus(422)->assertJsonValidationErrors('password');

        $this->post(route('security.setup.password'), [
            'current_password' => flowPassword('temp'), 'password' => flowPassword('new'), 'password_confirmation' => flowPassword('new'),
        ], $json)->assertOk()->assertExactJson(['redirect' => route('security.setup')]);

        expect($user->fresh()->must_change_password)->toBeFalse();
        $this->get(route('security.setup'))->assertSee(__('security.password.saved'));
    });
});
