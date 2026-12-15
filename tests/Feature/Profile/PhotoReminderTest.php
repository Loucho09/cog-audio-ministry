<?php

use App\Models\Branch;
use App\Models\User;
use App\Notifications\ProfilePhotoReminder;
use App\Support\SignInAs;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
});

test('a member without a photo sees the reminder on the home page, linking to Profile', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-photo-reminder', false)
        ->assertSee(route('profile.edit').'#photo', false)
        ->assertSee(__('terms.photo_reminder.title'));
});

test('the reminder goes away once the member has a photo', function () {
    $this->member->forceFill(['avatar_path' => 'avatars/me.webp'])->save();

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertDontSee('data-photo-reminder', false);
});

test('an admin without a photo sees the strip on admin pages, and not once they have one', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('data-photo-reminder-strip', false)
        ->assertSee(route('profile.edit').'#photo', false);

    $admin->forceFill(['avatar_path' => 'avatars/admin.webp'])->save();
    $this->get('/admin')->assertOk()->assertDontSee('data-photo-reminder-strip', false);
});

test('the strip is hidden while a super admin is signed in as a branch admin', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->withSession([SignInAs::SESSION_KEY => $super->id])
        ->get('/admin')->assertOk()->assertDontSee('data-photo-reminder-strip', false);
});

test('signing in without a photo sends one in-app notice, never twice and never by email', function () {
    $user = User::factory()->member($this->branch)->create(['password' => 'Secret-pass-123']);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123']);
    $notices = $user->notifications()->where('type', ProfilePhotoReminder::class)->get();
    expect($notices)->toHaveCount(1)
        ->and($notices->first()->data['url'])->toBe(route('profile.edit').'#photo');
    expect((new ProfilePhotoReminder)->via($user))->toBe(['database']);

    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123']);
    expect($user->notifications()->where('type', ProfilePhotoReminder::class)->count())->toBe(1);
});

test('signing in with a photo sends no notice', function () {
    Notification::fake();
    $user = User::factory()->member($this->branch)->create(['password' => 'Secret-pass-123', 'avatar_path' => 'avatars/x.webp']);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'Secret-pass-123']);

    Notification::assertNotSentTo($user, ProfilePhotoReminder::class);
});

test('opening the notice marks it read and lands on the photo form', function () {
    $this->member->notify(new ProfilePhotoReminder);
    $notice = $this->member->notifications()->first();

    $this->actingAs($this->member)->post(route('notifications.read', $notice->id))
        ->assertRedirect(route('profile.edit').'#photo');
    expect($notice->fresh()->read_at)->not->toBeNull();
});

test('someone who stays signed in gets the notice in Alerts on their next visit, once', function () {
    config(['ministry.photo_notice_on_visit' => true]);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk();
    $this->get(route('notifications.index'))->assertOk()->assertSee(__('terms.photo_reminder.notice'));
    $this->get(route('dashboard'));

    expect($this->member->notifications()->where('type', ProfilePhotoReminder::class)->count())->toBe(1);
});

test('no visit notice for someone with a photo, or while a super admin is signed in as them', function () {
    config(['ministry.photo_notice_on_visit' => true]);
    $withPhoto = User::factory()->member($this->branch)->create(['avatar_path' => 'avatars/x.webp']);
    $this->actingAs($withPhoto)->get(route('dashboard'))->assertOk();
    expect($withPhoto->notifications()->count())->toBe(0);

    $admin = User::factory()->branchAdmin($this->branch)->create();
    $super = User::factory()->superAdmin()->create();
    $this->actingAs($admin)->withSession([SignInAs::SESSION_KEY => $super->id])->get('/admin')->assertOk();
    expect($admin->notifications()->count())->toBe(0);
});
