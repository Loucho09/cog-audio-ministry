<?php

use App\Actions\ImportMembers;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->branch = Branch::factory()->create();
    $this->super = User::factory()->superAdmin()->create();
});

it('adds members from a CSV file and skips ones that already exist', function () {
    User::factory()->member($this->branch)->create(['email' => 'old@example.com']);
    $csv = "\xEF\xBB\xBFName,Email,Phone,Facebook\r\n"
        ."Ana Cruz,ANA@example.com,0917 123 4567,facebook.com/ana.cruz\r\n"
        ."Old Member,old@example.com,,\r\n"
        ."Ana Again,ana@example.com,,\r\n"
        ."No Email,,,\r\n"
        ."\"Santos, Ben\",ben@example.com,not a phone,https://example.com/x\r\n";

    $result = app(ImportMembers::class)->handle($this->super, $csv, $this->branch);

    expect($result)->toMatchArray(['created' => 2, 'skipped' => 2, 'emailed' => 0])
        ->and($result['invalid'])->toHaveCount(1);

    $ana = User::where('email', 'ana@example.com')->sole();
    expect($ana->name)->toBe('Ana Cruz')
        ->and($ana->phone)->toBe('+639171234567')
        ->and($ana->facebook_url)->toBe('https://www.facebook.com/ana.cruz')
        ->and($ana->branch_id)->toBe($this->branch->id)
        ->and($ana->hasRole('member'))->toBeTrue();

    $ben = User::where('email', 'ben@example.com')->sole();
    expect($ben->name)->toBe('Santos, Ben')->and($ben->phone)->toBeNull()->and($ben->facebook_url)->toBeNull();

    Notification::assertNothingSent();
});

it('sends welcome emails only when asked', function () {
    app(ImportMembers::class)->handle($this->super, "name,email\nAna,ana@example.com\n", $this->branch, true);

    Notification::assertSentTo(User::where('email', 'ana@example.com')->sole(), WelcomeSetPassword::class);
});

it('rejects a file without name and email columns', function () {
    app(ImportMembers::class)->handle($this->super, "first,last\nA,B\n", $this->branch);
})->throws(InvalidArgumentException::class);

it('lets only the super-admin import', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    app(ImportMembers::class)->handle($admin, "name,email\nAna,ana@example.com\n", $this->branch);
})->throws(AuthorizationException::class);

it('imports from the Members page', function () {
    $this->actingAs($this->super);
    $file = UploadedFile::fake()->createWithContent('members.csv', "name,email\nAna,ana@example.com\nBen,ben@example.com\n");

    Livewire::test(ListUsers::class)
        ->callAction('importMembers', data: ['file' => $file, 'branch_id' => $this->branch->id, 'send_welcome' => false])
        ->assertHasNoActionErrors()
        ->assertNotified('Import finished');

    expect(User::whereIn('email', ['ana@example.com', 'ben@example.com'])->count())->toBe(2);
});

it('hides the import button from branch admins', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    Livewire::test(ListUsers::class)->assertActionHidden('importMembers');
});
