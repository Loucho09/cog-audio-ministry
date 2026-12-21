<?php

use App\Models\User;
use App\Notifications\ConfirmEmailChange;
use App\Notifications\EmailChanged;
use App\Notifications\EmailChangeRequested;
use App\Services\AccountSecurity;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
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

it('refuses your own recovery email as your sign-in email', function () {
    $user = User::factory()->withVerifiedRecoveryEmail('mine@example.test')->create(['email' => 'me@example.test']);

    $this->actingAs($user)->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => 'mine@example.test', 'current_password' => 'password'])
        ->assertSessionHasErrors(['email' => __('security.email_change.own_recovery')]);

    expect($user->fresh()->email)->toBe('me@example.test')
        ->and($user->fresh()->pending_email)->toBeNull();
    Notification::assertNothingSent();
});

it('answers an address another account uses like a free one, and mails it nothing', function (string $kind) {
    User::factory()->withVerifiedRecoveryEmail('theirs-backup@example.test')->create(['email' => 'theirs@example.test']);
    $user = User::factory()->create(['email' => 'me@example.test']);
    $address = $kind === 'recovery' ? 'theirs-backup@example.test' : 'theirs@example.test';

    $this->actingAs($user)->from(route('profile.edit'))
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $address, 'current_password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', 'email-change-sent');

    expect($user->fresh()->email)->toBe('me@example.test')
        ->and($user->fresh()->pending_email)->toBe($address);
    Notification::assertNotSentTo(new AnonymousNotifiable, ConfirmEmailChange::class);
    Notification::assertSentTo(new AnonymousNotifiable, EmailChangeRequested::class,
        fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'me@example.test');

    // Even with the right link, the address is not taken over.
    $this->actingAs($user)->get(emailConfirmUrl($user, $address))->assertStatus(410);
    expect($user->fresh()->email)->toBe('me@example.test');
})->with(['sign-in email' => 'signin', 'recovery email' => 'recovery']);

it('shows the same page for a taken address and a free one', function () {
    User::factory()->create(['email' => 'taken@example.test']);
    $page = function (string $address) {
        $user = User::factory()->create(['name' => 'Ana Cruz']);
        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => $address, 'current_password' => 'password']);
        $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();

        return noLeakMain(preg_replace(['/name="_token" value="[^"]*"/', '/content="[^"]*" name="csrf-token"|name="csrf-token" content="[^"]*"/', '/'.preg_quote($user->email, '/').'/'], '', $html));
    };

    expect($page('taken@example.test'))->toBe(str_replace('f***@', 't***@', $page('free@example.test')));
});

it('counts a taken address against the hourly email limit too', function () {
    User::factory()->create(['email' => 'taken@example.test']);
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        app(AccountSecurity::class)->requestEmailChange($user, $i % 2 ? 'taken@example.test' : "free{$i}@example.test");
    }

    expect(fn () => app(AccountSecurity::class)->requestEmailChange($user, 'taken@example.test'))
        ->toThrow(ThrottleRequestsException::class);
});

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
