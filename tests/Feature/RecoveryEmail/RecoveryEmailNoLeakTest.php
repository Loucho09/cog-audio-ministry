<?php

use App\Models\User;
use App\Notifications\VerifyRecoveryEmail;
use App\Services\AccountSecurity;
use App\Support\MaskedEmail;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/** QA M6: the Security settings answer never shows whether an address belongs to another account. */
beforeEach(function () {
    Notification::fake();
});

it('gives the same answer for a taken and a free address, and mails only the free one', function () {
    User::factory()->create(['email' => 'member@example.org']);
    $user = User::factory()->withVerifiedRecoveryEmail('zed@other.test')->create();

    $this->actingAs($user)->from(route('settings.edit'))
        ->post(route('settings.recovery-email.update'), ['recovery_email' => 'member@example.org', 'current_password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('settings.edit').'#security')
        ->assertSessionHas('status', __('security.settings.sent', ['email' => 'member@example.org']));
    $takenPage = $this->get(route('settings.edit'))->assertOk()->getContent();

    $user->forceFill(['pending_recovery_email' => null])->save();

    $this->actingAs($user)->from(route('settings.edit'))
        ->post(route('settings.recovery-email.update'), ['recovery_email' => 'free@example.org', 'current_password' => 'password'])
        ->assertSessionHasNoErrors()->assertRedirect(route('settings.edit').'#security')
        ->assertSessionHas('status', __('security.settings.sent', ['email' => 'free@example.org']));
    $freePage = $this->get(route('settings.edit'))->assertOk()->getContent();

    // Same page apart from the address itself (and the form's token).
    $clean = fn (string $html, string $email) => preg_replace('/name="_token" value="[^"]*"|name="csrf-token" content="[^"]*"/', '', str_replace([$email, MaskedEmail::mask($email)], 'ADDRESS', noLeakMain($html)));
    expect($clean($takenPage, 'member@example.org'))->toBe($clean($freePage, 'free@example.org'));

    Notification::assertSentOnDemandTimes(VerifyRecoveryEmail::class, 1);
    Notification::assertSentOnDemand(VerifyRecoveryEmail::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'free@example.org');
});

it('sends nothing on resend for a taken address, and the link can never confirm it', function () {
    User::factory()->withVerifiedRecoveryEmail('their-recovery@example.org')->create();
    $user = User::factory()->withPendingRecoveryEmail('their-recovery@example.org')->create();

    $this->actingAs($user)->from(route('settings.edit'))->post(route('security.setup.resend'))
        ->assertSessionHasNoErrors()->assertSessionHas('status', __('security.recovery.resent'));

    Notification::assertNothingSent();
    expect(app(AccountSecurity::class)->verify($user, sha1('their-recovery@example.org')))->toBeFalse()
        ->and($user->fresh()->recovery_email)->not->toBe('their-recovery@example.org');
});

it('shows the same setup inbox page for a taken and a free address', function () {
    User::factory()->create(['email' => 'member@example.org']);
    $pages = [];

    foreach (['member@example.org', 'free@example.org'] as $address) {
        $user = User::factory()->withoutRecoveryEmail()->create(['email' => 'me'.count($pages).'@other.test']);
        $this->actingAs($user)->post(route('security.setup.recovery'), ['recovery_email' => $address, 'current_password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('security.setup'));
        $html = $this->get(route('security.setup'))->assertOk()->getContent();
        $pages[] = noLeakMain(preg_replace('/name="_token" value="[^"]*"|name="csrf-token" content="[^"]*"/', '',
            str_replace([$address, MaskedEmail::mask($address), $user->email, $user->name], ['ADDRESS', 'ADDRESS', 'ME', 'NAME'], $html)));
    }

    expect($pages[0])->toBe($pages[1]);
    Notification::assertSentOnDemandTimes(VerifyRecoveryEmail::class, 1);
});
