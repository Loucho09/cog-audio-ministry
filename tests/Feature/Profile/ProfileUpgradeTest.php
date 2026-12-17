<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Support\Initials;
use App\Support\PhotoDisk;
use App\Support\ProfilePhoto;
use App\Support\SignInAs;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(PhotoDisk::name());
    $this->branch = Branch::factory()->create(['name' => 'COG Trece']);
    $this->member = User::factory()->member($this->branch)->create();
});

function jpegUpload(int $w = 600, int $h = 400): UploadedFile
{
    $image = imagecreatetruecolor($w, $h);
    ob_start();
    imagejpeg($image);
    $bytes = ob_get_clean();
    $path = tempnam(sys_get_temp_dir(), 'pp');
    file_put_contents($path, $bytes);

    return new UploadedFile($path, 'me.jpg', 'image/jpeg', null, true);
}

// ---- Photo ----

test('a member adds a photo: saved as a small square, shown on Profile and in the menu', function () {
    $this->actingAs($this->member)->post(route('profile.photo.update'), ['photo' => jpegUpload()])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit').'#photo')
        ->assertSessionHas('status', 'photo-updated');

    $path = $this->member->refresh()->avatar_path;
    expect($path)->toStartWith('avatars/');
    Storage::disk(PhotoDisk::name())->assertExists($path);
    [$w, $h] = getimagesizefromstring(Storage::disk(PhotoDisk::name())->get($path));
    expect([$w, $h])->toBe([ProfilePhoto::SIZE, ProfilePhoto::SIZE]);

    $this->get(route('profile.edit'))->assertOk()
        ->assertSee('data-profile-photo-img', false)
        ->assertSee('an-me-photo', false)
        ->assertSee(__('terms.profile_page.photo_remove'));
});

test('a new photo replaces the old file, and remove brings the initials back', function () {
    $this->actingAs($this->member)->post(route('profile.photo.update'), ['photo' => jpegUpload()]);
    $first = $this->member->refresh()->avatar_path;

    $this->post(route('profile.photo.update'), ['photo' => jpegUpload(300, 500)]);
    $second = $this->member->refresh()->avatar_path;
    expect($second)->not->toBe($first);
    Storage::disk(PhotoDisk::name())->assertMissing($first);

    $this->delete(route('profile.photo.destroy'))->assertRedirect(route('profile.edit').'#photo');
    expect($this->member->refresh()->avatar_path)->toBeNull();
    Storage::disk(PhotoDisk::name())->assertMissing($second);
    $this->get(route('profile.edit'))->assertDontSee('data-profile-photo-img', false)->assertSee('ac-initials', false);
});

test('the account menu button hides its initials from screen readers and keeps its label', function () {
    $this->actingAs($this->member)->get(route('profile.edit'))->assertOk()
        ->assertSee('<span aria-hidden="true">'.Initials::of($this->member->name).'</span></button>', false)
        ->assertSee('aria-label="'.e(__('terms.shell.account_menu', ['name' => $this->member->name])).'"', false);
});

test('a file that is not a picture is turned away and nothing changes', function () {
    $this->actingAs($this->member)->from(route('profile.edit'))
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrorsIn('photo', 'photo');

    expect($this->member->refresh()->avatar_path)->toBeNull();
});

test('a picture that cannot be read is turned away with a kind message', function () {
    $path = tempnam(sys_get_temp_dir(), 'pp');
    file_put_contents($path, "\xFF\xD8\xFF".str_repeat('x', 200));
    $bad = new UploadedFile($path, 'broken.jpg', 'image/jpeg', null, true);

    expect(ProfilePhoto::replace($this->member, $bad))->toBeFalse()
        ->and($this->member->refresh()->avatar_path)->toBeNull();
});

test('guests cannot change a photo', function () {
    $this->post(route('profile.photo.update'), ['photo' => jpegUpload()])->assertRedirect(route('login'));
});

// ---- Dates ----

test('Profile shows member since and the last sign-in', function () {
    $this->member->forceFill(['created_at' => '2025-03-02 10:00:00', 'last_seen_at' => '2026-12-12 01:30:00'])->save();

    $this->actingAs($this->member)->get(route('profile.edit'))->assertOk()
        ->assertSeeInOrder([__('terms.profile_page.member_since'), 'Mar 2, 2025'])
        ->assertSee('data-profile-last-sign-in', false);
});

// ---- Members: skills and duties; admins: their branch ----

test('a member sees skills and a duty summary, not the branch card', function () {
    $this->actingAs($this->member)->get(route('profile.edit'))->assertOk()
        ->assertSee('profile-skills-heading', false)
        ->assertSee('data-profile-duties', false)
        ->assertSee(__('terms.profile_page.no_next_duty'))
        ->assertDontSee('data-profile-branch-card', false);
});

test('the duty summary shows the next accepted duty and duties served this year', function () {
    $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));

    $past = DutyAssignment::factory()->for($this->member)->create(['status' => DutyStatus::Accepted]);
    $past->event->forceFill(['starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addHours(2)])->save();

    $next = DutyAssignment::factory()->for($this->member)->create(['status' => DutyStatus::Accepted]);
    $next->event->forceFill(['name' => 'Sunday Worship', 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)])->save();

    // Declined and other people's duties do not count.
    $declined = DutyAssignment::factory()->for($this->member)->create(['status' => DutyStatus::Declined]);
    $declined->event->forceFill(['starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHour()])->save();

    $this->actingAs($this->member)->get(route('profile.edit'))->assertOk()
        ->assertSeeInOrder(['data-profile-next-duty', 'Sunday Worship'], false)
        ->assertSeeInOrder(['data-profile-served', '1 duty'], false);
});

test('a branch admin sees the branch they run, not skills or duties', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get(route('profile.edit'))->assertOk()
        ->assertSee('data-profile-branch-card', false)
        ->assertSeeInOrder(['data-profile-runs', 'COG Trece'], false)
        ->assertDontSee('profile-skills-heading', false)
        ->assertDontSee('data-profile-duties', false);
});

test('a super admin sees all branches', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->get(route('profile.edit'))->assertOk()
        ->assertSeeInOrder(['data-profile-runs', __('terms.profile_page.all_branches')], false);
});

// ---- Phone and Facebook on Profile ----

test('phone and Facebook are on Profile, and Settings points there', function () {
    $this->actingAs($this->member)->get(route('profile.edit'))->assertOk()
        ->assertSee('data-contact-section', false)
        ->assertSee('data-facebook-section', false);

    $this->get(route('settings.edit'))->assertOk()
        ->assertDontSee('data-contact-section', false)
        ->assertSee('data-contact-moved-link', false)
        ->assertSee(route('profile.edit').'#contact', false);
});

test('a super admin signed in as a branch admin cannot change that admin\'s photo', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->withSession([SignInAs::SESSION_KEY => $super->id]);
    $this->post(route('profile.photo.update'), ['photo' => jpegUpload()])->assertForbidden();
    $this->delete(route('profile.photo.destroy'))->assertForbidden();
    expect($admin->refresh()->avatar_path)->toBeNull();
});
