<?php

use App\Filament\Resources\MemberStories\Pages\CreateMemberStory;
use App\Models\Branch;
use App\Models\MemberStory;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('hides the stories chapter when none are published', function () {
    MemberStory::create(['name' => 'Ana', 'quote' => 'Draft only', 'is_published' => false]);

    $this->get('/')->assertOk()->assertDontSee('data-member-stories', false)->assertDontSee('Draft only');
});

it('shows published stories on the homepage in order', function () {
    MemberStory::create(['name' => 'Ben', 'role_label' => 'Livestream', 'quote' => 'Second story', 'is_published' => true, 'sort_order' => 2]);
    MemberStory::create(['name' => 'Ana', 'role_label' => 'Sound', 'quote' => 'First story', 'is_published' => true, 'sort_order' => 1]);

    $this->get('/')->assertOk()
        ->assertSee('data-member-stories', false)
        ->assertSeeInOrder(['First story', 'Second story']);
});

it('escapes story text', function () {
    MemberStory::create(['name' => 'X', 'quote' => '<script>alert(1)</script>', 'is_published' => true]);

    $this->get('/')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
});

it('lets only the super-admin manage stories', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())
        ->get('/admin/member-stories')->assertForbidden();

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get('/admin/member-stories')->assertOk();

    Livewire::test(CreateMemberStory::class)
        ->fillForm(['name' => 'Ana', 'role_label' => 'Sound', 'quote' => 'I love serving.', 'sort_order' => 0, 'is_published' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(MemberStory::where('name', 'Ana')->value('is_published'))->toBeTrue();
});
