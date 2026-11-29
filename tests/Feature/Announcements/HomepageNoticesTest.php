<?php

use App\Models\Announcement;
use App\Models\Branch;

it('hides the notices section when there are no public announcements', function () {
    Announcement::factory()->allBranches()->create(['title' => 'Members only', 'is_public' => false]);

    $this->get('/')->assertOk()->assertDontSee('id="notices"', false)->assertDontSee('Members only');
});

it('shows public live announcements, pinned first, max three', function () {
    $branch = Branch::factory()->create();
    Announcement::factory()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Alpha notice', 'publish_at' => now()->subDays(1)]);
    Announcement::factory()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Bravo notice', 'publish_at' => now()->subHours(2)]);
    Announcement::factory()->allBranches()->create(['is_public' => true, 'title' => 'Charlie notice', 'publish_at' => now()->subHours(3)]);
    Announcement::factory()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Pinned notice', 'is_pinned' => true, 'publish_at' => now()->subDays(20)]);

    $this->get('/')->assertOk()
        ->assertSee('id="notices"', false)
        ->assertSeeInOrder(['Pinned notice', 'Bravo notice', 'Charlie notice'])
        ->assertDontSee('Alpha notice')
        ->assertSee('All churches');
});

it('hides non-public, draft, scheduled and expired announcements', function () {
    $branch = Branch::factory()->create();
    Announcement::factory()->create(['branch_id' => $branch->id, 'is_public' => false, 'title' => 'Private one']);
    Announcement::factory()->draft()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Draft one']);
    Announcement::factory()->scheduled()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Scheduled one']);
    Announcement::factory()->expired()->create(['branch_id' => $branch->id, 'is_public' => true, 'title' => 'Expired one']);

    $this->get('/')->assertOk()
        ->assertDontSee('id="notices"', false)
        ->assertDontSee('Private one')
        ->assertDontSee('Draft one')
        ->assertDontSee('Scheduled one')
        ->assertDontSee('Expired one');
});

it('escapes announcement text on the homepage', function () {
    Announcement::factory()->allBranches()->create([
        'is_public' => true,
        'title' => '<b>Bold title</b>',
        'body' => "<script>alert('x')</script>\nNext line",
    ]);

    $this->get('/')->assertOk()
        ->assertDontSee("<script>alert('x')</script>", false)
        ->assertDontSee('<b>Bold title</b>', false)
        ->assertSee('&lt;script&gt;', false);
});
