<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\TrainingCertificates;
use Database\Seeders\TrainingContentSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ViewErrorBag;

// The last plain-card guest pages use the public (immersive) look; forms keep their actions and field names.

function assertImmersive(string $html, array $actions = [], array $names = []): void
{
    expect($html)->toContain('data-imm-dust')->toContain('class="imm imm-login"')->toContain('id="page-title"')
        ->toContain('content="noindex"');

    foreach ($actions as $action) {
        expect($html)->toContain('action="'.$action.'"');
    }

    foreach ($names as $name) {
        expect($html)->toContain('name="'.$name.'"');
    }
}

function guestPageMember(): Factory
{
    return User::factory()->member(Branch::factory()->create());
}

it('shows the signed-in auth pages in the public look', function (string $path, array $state, array $routes, array $names) {
    $user = guestPageMember()->create($state);

    $html = $this->actingAs($user)->get($path)->assertOk()->getContent();

    assertImmersive($html, array_map(route(...), $routes), $names);
})->with([
    'confirm password' => ['/confirm-password', [], ['password.confirm'], ['_token', 'password']],
    'verify email' => ['/verify-email', ['email_verified_at' => null], ['verification.send', 'logout'], ['_token']],
]);

it('shows the password step in the public look', function () {
    $user = guestPageMember()->withoutRecoveryEmail()->create(['must_change_password' => true]);

    $html = $this->actingAs($user)->get(route('security.setup'))->assertOk()->getContent();

    assertImmersive($html, [route('security.setup.password'), route('logout')], ['current_password', 'password', 'password_confirmation']);
    expect($html)->toContain('autocomplete="new-password"')->toContain('autocomplete="current-password"')
        ->toContain('aria-current="step"');
});

it('shows the recovery step, with skip for members, in the public look', function () {
    $user = guestPageMember()->withoutRecoveryEmail()->create();

    $html = $this->actingAs($user)->get(route('security.setup'))->assertOk()->getContent();

    assertImmersive($html, [route('security.setup.recovery'), route('security.setup.skip'), route('logout')], ['recovery_email', 'current_password']);
    expect($html)->toContain('autocomplete="email"');
});

it('shows the inbox step in the public look', function () {
    $user = guestPageMember()->withPendingRecoveryEmail()->create();

    $html = $this->actingAs($user)->get(route('security.setup'))->assertOk()->getContent();

    assertImmersive($html, [route('security.setup.resend'), route('security.setup.skip'), route('logout')]);
});

it('wires setup errors to their fields', function () {
    $user = guestPageMember()->withoutRecoveryEmail()->create();

    $this->actingAs($user)->from(route('security.setup'))
        ->post(route('security.setup.recovery'), ['recovery_email' => 'nope'])
        ->assertRedirect(route('security.setup'));

    $this->get(route('security.setup'))
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('id="recovery_email-error"', false)
        ->assertSee('aria-describedby="recovery-hint recovery_email-error"', false);
});

it('shows both recovery verify results in the public look', function () {
    $user = guestPageMember()->withPendingRecoveryEmail('backup@example.org')->create();
    $url = fn (string $email) => URL::temporarySignedRoute('security.recovery.verify', now()->addHour(), ['user' => $user->id, 'hash' => sha1($email)]);

    assertImmersive($this->get($url('other@example.org'))->assertStatus(410)->assertSee('role="alert"', false)->getContent());
    assertImmersive($this->get($url('backup@example.org'))->assertOk()->assertSee('role="status"', false)->getContent());
});

it('shows both sign-in email confirm results in the public look', function () {
    $user = guestPageMember()->create();
    $user->forceFill(['pending_email' => 'next@example.org'])->save();
    $url = fn (string $email) => URL::temporarySignedRoute('profile.email.confirm', now()->addHour(), ['user' => $user->id, 'hash' => sha1($email)]);

    $this->actingAs($user);
    assertImmersive($this->get($url('other@example.org'))->assertStatus(410)->assertSee('role="alert"', false)->getContent());
    assertImmersive($this->get($url('next@example.org'))->assertOk()->assertSee('role="status"', false)->getContent());
});

it('shows the certificate check, found and not found, in the public look', function () {
    assertImmersive($this->get(route('certificates.verify', 'ABCDEFGHJKMN'))->assertNotFound()->assertSee('data-verify-status="not_found"', false)
        ->assertDontSee(__('auth.login.members_area'))->getContent());
    // Members-only pages keep the label.
    $this->get(route('login'))->assertSee(__('auth.login.members_area'));

    $this->seed(TrainingContentSeeder::class);
    $branch = Branch::factory()->create(['name' => 'Home branch']);
    $member = User::factory()->member($branch)->create(['name' => 'Ana Cruz']);
    passOrientation($member);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($member, $key);
    }
    $certificate = app(TrainingCertificates::class)->confirmPractical(User::factory()->branchAdmin($branch)->create(), $member);

    $html = $this->get(route('certificates.verify', $certificate->code))->assertOk()
        ->assertSee('data-verify-status="valid"', false)->assertSee('Ana Cruz')->assertSee('Home branch')->getContent();

    assertImmersive($html);
});

// No route renders this view any more (ChangePasswordController redirects to the setup page), so render it directly.
it('renders the old change password view in the public look', function () {
    $this->actingAs(guestPageMember()->create());

    $html = view('auth.change-password', ['errors' => new ViewErrorBag])->render();

    assertImmersive($html, [route('password.change.store'), route('logout')], ['current_password', 'password', 'password_confirmation']);
});

it('gives the guest header a solid ground where content scrolls under it', function () {
    $this->get('/forgot-password')->assertSee('class="imm-bar imm-solid-bar"', false)->assertDontSee('data-imm-bar-scroll', false);
    // Login looks unchanged at the top; resources/js/immersive/entrances.js makes it solid on scroll.
    $this->get('/login')->assertSee('class="imm-bar" data-imm-bar-scroll', false);
});
