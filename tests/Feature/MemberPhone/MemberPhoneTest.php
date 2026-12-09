<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\User;
use App\Support\PhilippinePhone;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Contact phone (brain/Features/member-phone.md): own number on /settings, view only in /admin, branch scoped.

beforeEach(function () {
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->member = User::factory()->member($this->branchA)->create();
});

test('the settings page shows the contact number field', function () {
    $this->actingAs($this->member)->get(route('settings.edit'))
        ->assertOk()
        ->assertSee('data-contact-section', false)
        ->assertSee('autocomplete="tel"', false)
        ->assertSee('inputmode="tel"', false)
        ->assertSee(__('settings.contact.none'));
});

test('accepted formats are saved as +639 and shown as 0917 123 4567', function (string $typed) {
    $this->actingAs($this->member)->patch(route('settings.phone.update'), ['phone' => $typed])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.edit').'#contact')
        ->assertSessionHas('phone_status', 'saved');

    expect($this->member->refresh()->phone)->toBe('+639171234567')
        ->and(PhilippinePhone::format($this->member->phone))->toBe('0917 123 4567');

    $this->get(route('settings.edit'))->assertSee('0917 123 4567')->assertSee(__('settings.contact.saved'));
})->with(['09171234567', '+639171234567', '639171234567', '0917 123 4567', '0917-123-4567', '+63 917 123 4567', ' 0917 - 123 - 4567 ']);

test('invalid numbers are rejected and nothing is saved', function (string $typed) {
    $this->member->update(['phone' => '+639181112222']);

    $this->actingAs($this->member)->patch(route('settings.phone.update'), ['phone' => $typed])
        ->assertSessionHasErrorsIn('phone', 'phone')
        ->assertRedirect(route('settings.edit').'#contact');

    expect($this->member->refresh()->phone)->toBe('+639181112222');
})->with(['+63 0917 123 4567', '0917123456', '08171234567', '+6328123456', '12345', 'call me', '091712345678', '(0917) 123 4567']);

test('saving an empty number clears it', function (?string $empty) {
    $this->member->update(['phone' => '+639171234567']);

    $this->actingAs($this->member)->patch(route('settings.phone.update'), ['phone' => $empty])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('phone_status', 'cleared');

    expect($this->member->refresh()->phone)->toBeNull();
})->with(['', null]);

test('the phone form only ever changes the signed-in account', function () {
    $other = User::factory()->member($this->branchA)->create();

    $this->actingAs($this->member)->patch(route('settings.phone.update'), [
        'phone' => '09171234567',
        'user_id' => $other->id,
        'email' => 'hijack@example.test',
        'recovery_email' => 'evil@example.test',
    ])->assertSessionHasNoErrors();

    expect($other->refresh()->phone)->toBeNull()
        ->and($this->member->refresh()->email)->not->toBe('hijack@example.test')
        ->and($this->member->recovery_email)->not->toBe('evil@example.test');
});

test('guests cannot set a phone', function () {
    $this->patch(route('settings.phone.update'), ['phone' => '09171234567'])->assertRedirect(route('login'));
});

describe('admin visibility', function () {
    beforeEach(function () {
        Filament::setCurrentPanel('admin');
        $this->member->update(['phone' => '+639171234567']);
    });

    test('a super-admin sees any member phone on the list and the edit page', function () {
        $this->actingAs(User::factory()->superAdmin()->create());
        $other = User::factory()->member($this->branchB)->create(['phone' => '+639180001111']);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$this->member, $other])
            ->assertTableColumnFormattedStateSet('phone', '0917 123 4567', $this->member)
            ->assertTableColumnFormattedStateSet('phone', '0918 000 1111', $other);

        Livewire::test(EditUser::class, ['record' => $other->id])->assertSee('0918 000 1111');
    });

    test('a branch-admin sees their own-branch member phone', function () {
        $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

        Livewire::test(ListUsers::class)
            ->assertTableColumnFormattedStateSet('phone', '0917 123 4567', $this->member);

        Livewire::test(EditUser::class, ['record' => $this->member->id])->assertSee('0917 123 4567');
    });

    test('a branch-admin cannot see or open another branch user', function () {
        $this->actingAs(User::factory()->branchAdmin($this->branchB)->create());

        Livewire::test(ListUsers::class)->assertCanNotSeeTableRecords([$this->member]);
        $this->get("/admin/users/{$this->member->id}/edit")->assertNotFound();
    });

    test('a member cannot reach /admin', function () {
        $this->actingAs($this->member);

        $this->get('/admin')->assertRedirect(route('dashboard'));
        $this->get("/admin/users/{$this->member->id}/edit")->assertRedirect(route('dashboard'));
    });

    test('a branch-admin cannot change a phone through a crafted edit', function () {
        $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

        Livewire::test(EditUser::class, ['record' => $this->member->id])
            ->set('data.phone', '09998887777')
            ->call('save');

        expect($this->member->refresh()->phone)->toBe('+639171234567');
    });

    test('a super-admin cannot change a phone through a crafted edit either', function () {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(EditUser::class, ['record' => $this->member->id])
            ->set('data.phone', '09998887777')
            ->call('save');

        expect($this->member->refresh()->phone)->toBe('+639171234567');
    });
});

test('a phone sent as a list is rejected with a validation error, not a server error', function () {
    $this->member->update(['phone' => '+639181112222']);

    $this->actingAs($this->member)->patch(route('settings.phone.update'), ['phone' => ['09171234567']])
        ->assertRedirect(route('settings.edit').'#contact')
        ->assertSessionHasErrorsIn('phone', 'phone');

    expect($this->member->refresh()->phone)->toBe('+639181112222');
});
