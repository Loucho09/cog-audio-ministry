<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use Illuminate\Support\Str;

it('redirects guests away from the dashboard', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('shows own-branch and all-branch live announcements only', function () {
    $own = Branch::factory()->create();
    $other = Branch::factory()->create();
    Announcement::factory()->create(['branch_id' => $own->id, 'title' => 'Own branch post']);
    Announcement::factory()->allBranches()->create(['title' => 'Everyone post']);
    Announcement::factory()->create(['branch_id' => $other->id, 'title' => 'Other branch post']);
    Announcement::factory()->draft()->create(['branch_id' => $own->id, 'title' => 'Draft post']);
    Announcement::factory()->scheduled()->create(['branch_id' => $own->id, 'title' => 'Scheduled post']);
    Announcement::factory()->expired()->create(['branch_id' => $own->id, 'title' => 'Expired post']);

    $this->actingAs(User::factory()->member($own)->create())->get('/my/announcements')
        ->assertOk()
        ->assertSee('Own branch post')
        ->assertSee('Everyone post')
        ->assertDontSee('Other branch post')
        ->assertDontSee('Draft post')
        ->assertDontSee('Scheduled post')
        ->assertDontSee('Expired post');
});

it('lists pinned first then newest and caps at five', function () {
    $branch = Branch::factory()->create();
    Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Older post', 'publish_at' => now()->subDays(5)]);
    Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Newest post', 'publish_at' => now()->subHour()]);
    Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Pinned old post', 'is_pinned' => true, 'publish_at' => now()->subDays(9)]);

    $member = User::factory()->member($branch)->create();
    // Pinned posts stay on Home; the rest are on the Announcements page, newest first.
    $this->actingAs($member)->get('/dashboard')->assertSee('Pinned old post');
    $this->get('/my/announcements')->assertSeeInOrder(['Newest post', 'Older post']);

    Announcement::factory()->count(6)->create(['branch_id' => $branch->id, 'publish_at' => now()->subMinutes(5)]);

    $html = $this->actingAs(User::factory()->member($branch)->create())->get('/my/announcements')->getContent();
    expect(substr_count($html, 'data-announcement="'))->toBe(5);
});

it('escapes the body and keeps line breaks', function () {
    $branch = Branch::factory()->create();
    Announcement::factory()->create([
        'branch_id' => $branch->id,
        'title' => 'Escaped',
        'body' => "<script>alert('x')</script>\nSecond line ".str_repeat('More words here. ', 12), // long text sits behind Read more
    ]);

    $this->actingAs(User::factory()->member($branch)->create())->get('/my/announcements')
        ->assertOk()
        ->assertDontSee("<script>alert('x')</script>", false)
        ->assertSee('&lt;script&gt;', false)
        ->assertSee('<br />', false);
});

it('shows a warm empty state', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/my/announcements')->assertOk()->assertSee('No other announcements right now.');
});

it('renders announcement items in the bell even after the post is deleted', function () {
    $branch = Branch::factory()->create();
    $user = User::factory()->member($branch)->create();
    $announcement = Announcement::factory()->create(['branch_id' => $branch->id, 'title' => 'Gone soon']);

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => AnnouncementPosted::class,
        'data' => (new AnnouncementPosted($announcement))->toArray($user),
    ]);

    $announcement->delete();

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('New announcement: Gone soon');

    $id = $user->notifications()->first()->id;
    $this->actingAs($user)->post(route('notifications.read', $id))->assertRedirect(route('dashboard'));
});
