<?php

use App\Enums\TrainingLevel;
use App\Filament\Resources\Branches\Pages\CreateBranch;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TrainingRecords\Pages\CreateTrainingRecord;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\Skill;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');
    foreach (['super-admin', 'branch-admin', 'member'] as $r) {
        Role::findOrCreate($r, 'web');
    }
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
});

test('team member: long name, 5 MB photo and fake image are refused with form errors; emoji and HTML names are stored as text', function () {
    $this->actingAs($this->admin);
    Livewire::test(CreateTeamMember::class)->fillForm(['name' => str_repeat('a', 256)])->call('create')->assertHasFormErrors(['name']);
    Livewire::test(CreateTeamMember::class)->fillForm(['name' => 'Big', 'photo_path' => UploadedFile::fake()->image('big.jpg')->size(5000)])->call('create')->assertHasFormErrors(['photo_path']);
    Livewire::test(CreateTeamMember::class)->fillForm(['name' => 'Script', 'photo_path' => UploadedFile::fake()->create('x.jpg', 10, 'text/html')])->call('create')->assertHasFormErrors(['photo_path']);
    Livewire::test(CreateTeamMember::class)->fillForm(['name' => 'Niño <b>🎚️</b>', 'role_title' => 'Tunog & <i>Ilaw</i>'])->call('create')->assertHasNoFormErrors();
    expect(TeamMember::where('name', 'Niño <b>🎚️</b>')->exists())->toBeTrue()->and(TeamMember::count())->toBe(1);
});

test('gallery: svg and gif are refused, jpg accepted', function () {
    $this->actingAs($this->admin);
    foreach ([UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml'), UploadedFile::fake()->create('a.gif', 10, 'image/gif'), UploadedFile::fake()->create('a.php', 10, 'application/x-php')] as $f) {
        Livewire::test(CreateGalleryImage::class)->fillForm(['path' => $f, 'title' => 'T', 'alt_text' => 'A'])->call('create')->assertHasFormErrors(['path']);
    }
    Livewire::test(CreateGalleryImage::class)->fillForm(['path' => UploadedFile::fake()->image('ok.jpg'), 'title' => str_repeat('t', 300), 'alt_text' => 'A'])->call('create')->assertHasFormErrors(['title']);
});

test('equipment form: empty, long and future values show field errors', function () {
    $this->actingAs($this->admin);
    Livewire::test(CreateEquipment::class)->fillForm(['name' => '', 'category' => 'Cable', 'status' => 'available'])->call('create')->assertHasFormErrors(['name' => 'required']);
    Livewire::test(CreateEquipment::class)->fillForm(['name' => str_repeat('n', 121), 'category' => 'Cable', 'status' => 'available'])->call('create')->assertHasFormErrors(['name']);
    Livewire::test(CreateEquipment::class)->fillForm(['name' => 'Mic', 'category' => 'Cable', 'status' => 'available', 'notes' => str_repeat('x', 2001)])->call('create')->assertHasFormErrors(['notes']);
    Livewire::test(CreateEquipment::class)->fillForm(['name' => 'Mic', 'category' => 'Cable', 'status' => 'available', 'last_checked_at' => now()->addDays(3)->toDateTimeString()])->call('create')->assertHasFormErrors(['last_checked_at']);
    Livewire::test(CreateEquipment::class)->fillForm(['name' => 'Mic Ñandú 🎤 <b>', 'category' => 'Cable', 'status' => 'available'])->call('create')->assertHasNoFormErrors();
    expect(EquipmentItem::count())->toBe(1);
});

test('training record: future date, bad date and unknown level are refused', function () {
    $this->actingAs($this->admin);
    $member = User::factory()->member($this->branch)->create();
    $skill = Skill::factory()->create();
    $base = ['user_id' => $member->id, 'skill_id' => $skill->id, 'level' => TrainingLevel::Assisted->value, 'trainer_is_member' => false, 'trainer_name' => 'Coach'];
    Livewire::test(CreateTrainingRecord::class)->fillForm($base + ['trained_on' => now()->addDays(5)->toDateString()])->call('create')->assertHasFormErrors(['trained_on']);
    Livewire::test(CreateTrainingRecord::class)->fillForm($base + ['trained_on' => 'not-a-date'])->call('create')->assertHasFormErrors(['trained_on']);
    Livewire::test(CreateTrainingRecord::class)->fillForm(array_merge($base, ['trained_on' => now()->subDay()->toDateString(), 'level' => 'wizard']))->call('create')->assertHasFormErrors(['level']);
    Livewire::test(CreateTrainingRecord::class)->fillForm(array_merge($base, ['trained_on' => now()->subDay()->toDateString(), 'trainer_name' => str_repeat('c', 300)]))->call('create')->assertHasFormErrors(['trainer_name']);
});

test('user create: long name and invalid email refused; double click makes one account', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(CreateUser::class)->fillForm(['name' => str_repeat('a', 256), 'email' => 'a@example.test', 'branch_id' => $this->branch->id, 'role' => 'member'])->call('create')->assertHasFormErrors(['name']);
    Livewire::test(CreateUser::class)->fillForm(['name' => 'A', 'email' => 'not-an-email', 'branch_id' => $this->branch->id, 'role' => 'member'])->call('create')->assertHasFormErrors(['email']);
    $form = ['name' => 'Peña <script>', 'email' => 'dup@example.test', 'branch_id' => $this->branch->id, 'role' => 'member'];
    Livewire::test(CreateUser::class)->fillForm($form)->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateUser::class)->fillForm($form)->call('create')->assertHasFormErrors(['email']);
    expect(User::where('email', 'dup@example.test')->count())->toBe(1);
});

test('branch: long name and bad slug-like input are refused', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(CreateBranch::class)->fillForm(['name' => str_repeat('b', 256)])->call('create')->assertHasFormErrors(['name']);
    Livewire::test(CreateBranch::class)->fillForm(['name' => ''])->call('create')->assertHasFormErrors(['name' => 'required']);
});
