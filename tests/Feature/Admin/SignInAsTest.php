<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Support\SignInAs;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

// Super-admin "Sign in as" a branch admin, and "Back to my account".

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    foreach (['super-admin', 'branch-admin', 'member'] as $role) {
        Role::findOrCreate($role, 'web');
    }
    $this->branch = Branch::factory()->create(['name' => 'Trece']);
    $this->super = User::factory()->superAdmin()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create(['name' => 'Trece Admin']);
});

it('lets the super-admin pick a branch and sign in as its only admin, and logs it', function () {
    $this->actingAs($this->super);

    Livewire::test(ListUsers::class)
        ->callAction('signInAsBranch', ['branch_id' => $this->branch->id])
        ->assertHasNoActionErrors()
        ->assertRedirect();

    expect(auth()->id())->toBe($this->admin->id)
        ->and(session(SignInAs::SESSION_KEY))->toBe($this->super->id)
        ->and(SecurityEvent::query()->where('action', 'signed_in_as')->where('actor_id', $this->super->id)->where('user_id', $this->admin->id)->exists())->toBeTrue();
});

it('asks which admin when the branch has more than one', function () {
    $second = User::factory()->branchAdmin($this->branch)->create(['name' => 'Another Admin']);
    $this->actingAs($this->super);

    Livewire::test(ListUsers::class)
        ->callAction('signInAsBranch', ['branch_id' => $this->branch->id])
        ->assertHasActionErrors(['user_id' => 'required']);

    expect(auth()->id())->toBe($this->super->id);

    Livewire::test(ListUsers::class)
        ->callAction('signInAsBranch', ['branch_id' => $this->branch->id, 'user_id' => $second->id])
        ->assertRedirect();

    expect(auth()->id())->toBe($second->id);
});

it('marks a branch with no admin and never signs in there', function () {
    $empty = Branch::factory()->create(['name' => 'Silang']);
    $member = User::factory()->create(['branch_id' => $empty->id]);
    $member->assignRole('member');

    expect(SignInAs::branchOptions()[$empty->id])->toBe('Silang (no branch admin yet)')
        ->and(SignInAs::branchOptions()[$this->branch->id])->toBe('Trece')
        ->and(SignInAs::targetFor($empty))->toBeNull()
        ->and(SignInAs::targetFor($this->branch, $member->id))->toBeNull()
        ->and(SignInAs::targetFor($this->branch)?->id)->toBe($this->admin->id);
});

it('shows the banner and goes back to the super-admin account', function () {
    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    $this->get('/admin')->assertOk()->assertSee('data-sign-in-as-banner', false)->assertSee('Signed in as Trece Admin');

    $this->post(route('sign-in-as.back'))->assertRedirect();

    expect(auth()->id())->toBe($this->super->id)
        ->and(session(SignInAs::SESSION_KEY))->toBeNull()
        ->and(SecurityEvent::query()->where('action', 'signed_back')->exists())->toBeTrue();
});

it('offers sign in as a branch only to the super-admin, only into branch admins', function () {
    $member = User::factory()->create(['branch_id' => $this->branch->id]);
    $member->assignRole('member');
    $otherSuper = User::factory()->superAdmin()->create();

    expect(SignInAs::allowed($this->super, $this->admin))->toBeTrue()
        ->and(SignInAs::allowed($this->super, $member))->toBeFalse()
        ->and(SignInAs::allowed($this->super, $otherSuper))->toBeFalse()
        ->and(SignInAs::allowed($this->super, $this->super))->toBeFalse()
        ->and(SignInAs::allowed($this->admin, User::factory()->branchAdmin($this->branch)->create()))->toBeFalse();

    $this->actingAs($this->admin);
    Livewire::test(ListUsers::class)->assertActionHidden('signInAsBranch');
});

it('refuses to start for anyone but the super-admin', function () {
    $other = User::factory()->branchAdmin($this->branch)->create();
    $this->actingAs($this->admin);

    expect(fn () => SignInAs::start(request(), $this->admin, $other))->toThrow(HttpException::class);
});

it('keeps the branch admin\'s own password and recovery settings locked while signed in as them', function () {
    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    $this->put(route('password.update'), ['current_password' => 'x', 'password' => 'Something-long-1', 'password_confirmation' => 'Something-long-1'])->assertForbidden();
    $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.test'])->assertForbidden();
    $this->post(route('settings.recovery-email.update'), ['recovery_email' => 'r@example.test'])->assertForbidden();
});

it('skips the secure your account page for a signed in as session', function () {
    $this->admin->forceFill(['must_change_password' => true])->save();
    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    $this->get('/admin')->assertOk();
});

it('ignores a stale flag and does nothing when going back without one', function () {
    $this->actingAs($this->super)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    expect(SignInAs::active())->toBeFalse();

    $this->post(route('sign-in-as.back'))->assertRedirect();
    expect(auth()->id())->toBe($this->super->id);
});

it('shows no banner normally', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('data-sign-in-as-banner', false);
});

it('never lets a branch admin start a switch, even when signed in through one', function () {
    $other = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    // Hidden for them (Filament refuses to run a hidden action), and the server check refuses it too.
    Livewire::test(ListUsers::class)->assertActionHidden('signInAsBranch');

    expect(auth()->id())->toBe($this->admin->id)
        ->and(SecurityEvent::query()->where('action', 'signed_in_as')->exists())->toBeFalse()
        ->and(fn () => SignInAs::start(request(), $this->admin, $other))->toThrow(HttpException::class);
});

it('puts Switch admin next to Log out for the super-admin, and opens the branch pick', function () {
    $this->actingAs($this->super)->get('/admin')->assertOk()
        ->assertSee('data-menu-switch-admin', false)->assertSee('Switch admin')
        ->assertDontSee('data-menu-switch-back', false);

    Livewire::withQueryParams(['action' => 'signInAsBranch'])->test(ListUsers::class)->call('mountDefaultActions')->assertSet('mountedActions.0.name', 'signInAsBranch');
});

it('shows Back to my account next to Log out while switched, and nothing for a plain branch admin', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertDontSee('data-menu-switch-admin', false)->assertDontSee('data-menu-switch-back', false);

    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id])->get('/admin')->assertOk()
        ->assertSee('data-menu-switch-back', false)->assertDontSee('data-menu-switch-admin', false);
});

it('starts each switch with a fresh session, so a full one never signs the super-admin out', function () {
    $this->actingAs($this->super);
    session()->put('filament.tables.saved-filters', str_repeat('x', 3000));

    Livewire::test(ListUsers::class)
        ->callAction('signInAsBranch', ['branch_id' => $this->branch->id])
        ->assertRedirect();

    expect(auth()->id())->toBe($this->admin->id)
        ->and(session()->has('filament.tables.saved-filters'))->toBeFalse()
        ->and(session(SignInAs::SESSION_KEY))->toBe($this->super->id);

    session()->put('filament.tables.saved-filters', str_repeat('y', 3000));
    $this->post(route('sign-in-as.back'))->assertRedirect();

    expect(auth()->id())->toBe($this->super->id)
        ->and(session()->has('filament.tables.saved-filters'))->toBeFalse()
        ->and(session()->has(SignInAs::SESSION_KEY))->toBeFalse();
});

it('draws the banner inside the admin styles, with a Switch back button', function () {
    $this->actingAs($this->admin)->withSession([SignInAs::SESSION_KEY => $this->super->id]);

    $this->get('/admin')->assertOk()
        ->assertSee('data-sign-in-as-banner role="region"', false)
        ->assertSee('class="cog-admin-home"', false)
        ->assertSee('Switch back')
        ->assertSee('Trece · Changes are saved under their name.', false);
});
