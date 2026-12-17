<?php

use App\Models\User;
use App\Notifications\ConfirmEmailChange;
use App\Notifications\EmailChanged;
use App\Notifications\EmailChangeRequested;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    Notification::fake();
});

function emailConfirmUrl(User $user, string $email): string
{
    return URL::temporarySignedRoute('profile.email.confirm', now()->addHour(), ['user' => $user->id, 'hash' => sha1($email)]);
}

it('changes the sign-in email only after the new address confirms, and tells the old address', function () {
    $user = User::factory()->create(['email' => 'old@example.test']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => 'new@example.test', 'current_password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', 'email-change-sent');

    $user->refresh();
    expect($user->email)->toBe('old@example.test')
        ->and($user->pending_email)->toBe('new@example.test');

    Notification::assertSentOnDemand(ConfirmEmailChange::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'new@example.test');
    Notification::assertSentOnDemand(EmailChangeRequested::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'old@example.test');
    Notification::assertNotSentTo(new AnonymousNotifiable, EmailChanged::class);

    $this->get(emailConfirmUrl($user, 'new@example.test'))->assertOk()->assertSee(__('security.email_change.ok_title'));

    $user->refresh();
    expect($user->email)->toBe('new@example.test')
        ->and($user->pending_email)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull();

    Notification::assertSentOnDemand(EmailChanged::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'old@example.test');

    // Single use: the same link does nothing the second time.
    $this->get(emailConfirmUrl($user, 'new@example.test'))->assertStatus(410);
});

it('refuses a confirm link opened by another account or carrying another address', function () {
    $owner = User::factory()->create(['email' => 'owner@example.test']);
    $other = User::factory()->create(['email' => 'other@example.test']);
    $owner->forceFill(['pending_email' => 'owner-new@example.test'])->save();

    $this->actingAs($other)->get(emailConfirmUrl($owner, 'owner-new@example.test'))->assertForbidden();

    $this->actingAs($owner)->get(emailConfirmUrl($owner, 'someone-else@example.test'))->assertStatus(410);

    // An unsigned or tampered link is refused before anything runs.
    $this->actingAs($owner)->get(route('profile.email.confirm', ['user' => $owner->id, 'hash' => sha1('owner-new@example.test')]))->assertForbidden();

    expect($owner->fresh()->email)->toBe('owner@example.test')
        ->and($owner->fresh()->pending_email)->toBe('owner-new@example.test')
        ->and($other->fresh()->email)->toBe('other@example.test');
    Notification::assertNotSentTo(new AnonymousNotifiable, EmailChanged::class);
});

it('rejects an address that is any account\'s recovery email, your own included', function (string $whose) {
    $user = User::factory()->withVerifiedRecoveryEmail('mine@example.test')->create(['email' => 'me@example.test']);
    User::factory()->withVerifiedRecoveryEmail('theirs@example.test')->create();
    $address = $whose === 'own' ? 'mine@example.test' : 'theirs@example.test';

    $this->actingAs($user)->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $address, 'current_password' => 'password'])
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('me@example.test')
        ->and($user->fresh()->pending_email)->toBeNull();
    Notification::assertNothingSent();
})->with(['another account' => 'other', 'your own' => 'own']);

it('lets the member cancel a pending change, which kills the link', function () {
    $user = User::factory()->create(['email' => 'keep@example.test']);
    $user->forceFill(['pending_email' => 'maybe@example.test'])->save();

    $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('data-email-pending', false);

    $this->actingAs($user)->delete(route('profile.email.cancel'))
        ->assertRedirect(route('profile.edit'))->assertSessionHas('status', 'email-change-cancelled');

    expect($user->fresh()->pending_email)->toBeNull();
    $this->actingAs($user)->get(emailConfirmUrl($user, 'maybe@example.test'))->assertStatus(410);
    expect($user->fresh()->email)->toBe('keep@example.test');
});
