<?php

use App\Models\Branch;
use App\Models\User;
use App\Notifications\VerifyRecoveryEmail;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

function skippedMember(): User
{
    return User::factory()->member(Branch::factory()->create())->withoutRecoveryEmail()->create(['recovery_email_skipped_at' => now()]);
}

it('shows the dashboard reminder until a recovery email is verified', function () {
    $this->actingAs(skippedMember())->get('/dashboard')->assertOk()
        ->assertSee(__('security.dashboard.reminder'))
        ->assertSee(route('settings.edit').'#security', false);

    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/dashboard')->assertOk()->assertDontSee(__('security.dashboard.reminder'));
});

it('shows the masked verified recovery email in settings', function () {
    $user = User::factory()->member(Branch::factory()->create())->withVerifiedRecoveryEmail('juan@gmail.com')->create();

    $this->actingAs($user)->get('/settings')->assertOk()
        ->assertSee('j***@gmail.com')
        ->assertDontSee('juan@gmail.com')
        ->assertSee(__('security.settings.verified'));
});

it('shows a missing and a pending recovery email', function () {
    $user = skippedMember();
    $this->actingAs($user)->get('/settings')->assertOk()
        ->assertSee(__('security.settings.none'))
        ->assertSee(__('security.settings.not_verified'));

    $user->forceFill(['pending_recovery_email' => 'xavier@example.org'])->save();
    $this->actingAs($user->fresh())->get('/settings')->assertOk()
        ->assertSee(__('security.settings.pending', ['email' => 'x***@example.org']))
        ->assertSee(__('security.recovery.resend'));
});

it('changes the recovery email with the current password and keeps the old one active', function () {
    $user = User::factory()->member(Branch::factory()->create())->withVerifiedRecoveryEmail('old@example.org')->create();

    $this->actingAs($user)->post(route('settings.recovery-email.update'), [
        'recovery_email' => 'new@example.org', 'current_password' => 'password',
    ])->assertRedirect(route('settings.edit').'#security')->assertSessionHas('status');

    $user->refresh();
    expect($user->pending_recovery_email)->toBe('new@example.org')
        ->and($user->recovery_email)->toBe('old@example.org');
    Notification::assertSentOnDemand(VerifyRecoveryEmail::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'new@example.org');
});

it('requires the current password and refuses the current recovery email', function () {
    $user = User::factory()->member(Branch::factory()->create())->withVerifiedRecoveryEmail('old@example.org')->create();

    $this->actingAs($user)->post(route('settings.recovery-email.update'), [
        'recovery_email' => 'new@example.org', 'current_password' => 'wrong',
    ])->assertSessionHasErrors('current_password');

    $this->post(route('settings.recovery-email.update'), [
        'recovery_email' => 'OLD@example.org', 'current_password' => 'password',
    ])->assertSessionHasErrors(['recovery_email' => __('security.validation.same_as_current')]);

    expect($user->fresh()->pending_recovery_email)->toBeNull();
    Notification::assertNothingSent();
});

it('lets an admin use the settings security section', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->get('/settings')->assertOk()->assertSee(__('security.settings.heading'));
});

it('keeps guests out', function () {
    $this->post(route('settings.recovery-email.update'), ['recovery_email' => 'a@example.org'])->assertRedirect(route('login'));
});
