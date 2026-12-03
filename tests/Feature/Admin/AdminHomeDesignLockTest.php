<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Services\AdminTodo;
use App\Support\AgoLabel;
use App\Support\ServiceLabel;
use Illuminate\Support\Str;

/*
 * The /admin home built to the owner's design lock (docs/design/admin-dashboard/reference, 2026-12-04).
 * Checks the copy per size, the one filled button, the colour roles and the page chrome, through the page and AdminTodo.
 */

beforeEach(function () {
    $this->dasma = Branch::factory()->create(['name' => 'Lock Branch']);
    $this->other = Branch::factory()->create(['name' => 'Other Branch']);
    $this->admin = User::factory()->branchAdmin($this->dasma)->create(['name' => 'Lara Lock']);
    $this->travelTo(now()->startOfWeek()->addHours(8));
});

function lockCover(Branch $branch): DutySwap
{
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => 'Salvation Night', 'starts_at' => now()->addDays(2)->setTime(19, 0), 'ends_at' => now()->addDays(2)->setTime(21, 0)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => 'Front of House']);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $branch->id, 'duty_role_id' => $role->id,
        'user_id' => User::factory()->member($branch)->create(['name' => 'Rhea Asker'])->id, 'status' => DutyStatus::SwapRequested,
    ]);

    return DutySwap::create([
        'branch_id' => $branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id,
        'claimed_by' => User::factory()->member($branch)->create(['name' => 'Carl Cover'])->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
    ]);
}

it('draws its own navigation on /admin and leaves the widgets out', function () {
    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('data-admin-shell')
        ->toContain('data-admin-sidebar')
        ->toContain('data-admin-rail')
        ->toContain('data-admin-bottom')
        ->toContain('View homepage as visitor')
        ->toContain('ADMIN · LOCK BRANCH')
        ->not->toContain('data-preview-site-card');
});

it('uses the size-specific wording for each To do row', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->dasma->id, 'full_name' => 'Ana Applicant', 'created_at' => now()]);
    lockCover($this->dasma);

    $rows = app(AdminTodo::class)->for($this->admin)->keyBy('kind');
    $day = now()->addDays(2)->format('D');

    expect($rows['application']->text('pc', 'title'))->toBe('Ana Applicant wants to join')
        ->and($rows['application']->text('pc', 'hint'))->toBe('Applied today')
        ->and($rows['application']->text('phone', 'title'))->toBe('Ana Applicant')
        ->and($rows['application']->text('phone', 'hint'))->toBe('Wants to join · today')
        ->and($rows['cover']->text('pc', 'title'))->toBe("Carl can cover Rhea · {$day} Salvation Night")
        ->and($rows['cover']->text('pc', 'hint'))->toBe('Front of House · 7:00 PM')
        ->and($rows['cover']->text('tablet', 'title'))->toBe('Carl can cover Rhea')
        ->and($rows['cover']->text('tablet', 'hint'))->toBe("{$day} Salvation Night · Front of House")
        ->and($rows['cover']->text('phone', 'title'))->toBe('Carl can cover')
        ->and($rows['cover']->text('phone', 'hint'))->toBe("{$day} Salvation Night");
});

it('fills only the Approve button and paints Cover and Empty spots orange', function () {
    lockCover($this->dasma);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->dasma->id]);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();
    $todo = Str::betweenFirst($html, 'data-todo-list', '</section>');

    expect(substr_count($todo, 'bg-button text-white'))->toBe(1)
        ->and(Str::betweenFirst($todo, 'data-inbox="cover"', '</li>'))->toContain('bg-button text-white')->toContain('bg-warn-tint text-warn')
        ->and(Str::betweenFirst($todo, 'data-inbox="application"', '</li>'))->toContain('border-primary')->not->toContain('bg-button');
});

it('paints the CH 02 number orange-red only when there are empty spots', function () {
    $html = $this->actingAs($this->admin)->get('/admin')->getContent();
    expect($html)->toMatch('#<span class="[^"]*" data-empty-spots="0">#')->not->toMatch('#text-warn" data-empty-spots="0"#');

    $event = Event::factory()->create(['branch_id' => $this->dasma->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    $event->dutySlots()->create(['duty_role_id' => DutyRole::factory()->create(['branch_id' => $this->dasma->id])->id, 'quantity' => 2]);

    expect($this->actingAs($this->admin)->get('/admin')->getContent())->toMatch('#text-warn" data-empty-spots="2"#');
});

it('says You are all set and Nothing needs you when the list is empty', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee("You're all set today")
        ->assertSee('Nothing needs you right now.')
        ->assertSee('Pin an announcement');
});

it('names services long, medium and short, and day-named services by their time', function () {
    $night = Event::factory()->make(['name' => 'Empowered Night', 'starts_at' => now()->next('Saturday')->setTime(17, 30)]);
    $sunday = Event::factory()->make(['name' => 'Sunday Service', 'starts_at' => now()->next('Sunday')->setTime(11, 30)]);

    expect(ServiceLabel::for($night))->toBe('Sat Empowered Night')
        ->and(ServiceLabel::for($night, ServiceLabel::MEDIUM))->toBe('Sat Empowered')
        ->and(ServiceLabel::for($night, ServiceLabel::SHORT))->toBe('Sat')
        ->and(ServiceLabel::for($sunday, ServiceLabel::SHORT))->toBe('Sun 11:30 AM');
});

it('prints activity times as MIN, HR and TODAY', function () {
    expect(AgoLabel::activity(now()->subMinutes(10)))->toBe('10 MIN')
        ->and(AgoLabel::activity(now()->subMinutes(10), true))->toBe('10 MIN AGO')
        ->and(AgoLabel::activity(now()->subMinutes(70), true))->toBe('1 HR AGO')
        ->and(AgoLabel::activity(now()->subHours(5)))->toBe('TODAY')
        ->and(AgoLabel::daysAgo(now()->subDays(2)))->toBe('2 days ago');
});

it('keeps another branch off the locked home and refuses a guest', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->other->id, 'full_name' => 'Hidden Person']);

    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('Hidden Person');
    auth()->logout();
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lists only Application, Cover, Empty spots and Gear in To do, and at most 3 activity lines', function () {
    $event = Event::factory()->create(['branch_id' => $this->dasma->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $this->dasma->id]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->dasma->id, 'duty_role_id' => $role->id,
        'user_id' => User::factory()->member($this->dasma)->create()->id, 'status' => DutyStatus::Declined]);
    Announcement::factory()->create(['branch_id' => $this->dasma->id, 'publish_at' => null]);
    JoinApplication::factory()->pending()->count(4)->create(['branch_id' => $this->dasma->id]);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();

    expect($html)->not->toContain('data-inbox="declined-duties"')->not->toContain('data-inbox="announcement-drafts"')
        ->toContain('4 things need you today')
        ->and(substr_count(Str::betweenFirst($html, 'data-activity', '</section>'), '<time'))->toBe(3);
});
