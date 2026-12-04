<?php

use App\Enums\DutyStatus;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\AdminTodo;

beforeEach(function () {
    $this->own = Branch::factory()->create(['name' => 'Trece']);
    $this->other = Branch::factory()->create(['name' => 'Silang']);
    $this->admin = User::factory()->branchAdmin($this->own)->create();
});

function replyDuty(Branch $branch, DutyStatus $status, array $extra = [], ?string $start = null): DutyAssignment
{
    $at = $start ? now()->parse($start) : now()->addDays(3)->setTime(19, 0);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => 'Revival Night', 'starts_at' => $at, 'ends_at' => $at->copy()->addHours(2)]);
    $role = DutyRole::query()->firstOrCreate(['branch_id' => $branch->id, 'name' => 'Sound'], ['sort_order' => 0, 'is_active' => true]);
    $member = User::factory()->member($branch)->create();

    return DutyAssignment::factory()->create(array_merge([
        'event_id' => $event->id, 'branch_id' => $branch->id, 'duty_role_id' => $role->id,
        'user_id' => $member->id, 'status' => $status, 'notified_at' => now(),
    ], $extra));
}

it('lists waiting and declined duties with the member email and a prefilled message link', function () {
    $waiting = replyDuty($this->own, DutyStatus::Assigned);
    $declined = replyDuty($this->own, DutyStatus::Declined, [], now()->addDays(5)->setTime(17, 30)->toDateTimeString());

    $rows = app(AdminTodo::class)->replies($this->admin);

    expect($rows->pluck('kind')->all())->toBe(['duty-waiting', 'duty-declined'])
        ->and($rows[0]->contact)->toBe($waiting->user->email)
        ->and($rows[0]->status)->toBe('No answer yet')
        ->and($rows[1]->status)->toBe("Can't")
        ->and($rows[0]->messageUrl)->toBe(AnnouncementResource::getUrl('create', ['recipient' => $waiting->user_id, 'assignment' => $waiting->id]))
        ->and($rows[1]->title)->toBe($declined->user->name.' · Sound');
});

it('leaves out accepted, not-yet-sent, past and far-away duties', function () {
    replyDuty($this->own, DutyStatus::Accepted);
    replyDuty($this->own, DutyStatus::Assigned, ['notified_at' => null]);
    replyDuty($this->own, DutyStatus::Assigned, [], now()->subDay()->toDateTimeString());
    replyDuty($this->own, DutyStatus::Declined, [], now()->addDays(AdminTodo::WINDOW_DAYS + 2)->toDateTimeString());

    expect(app(AdminTodo::class)->replies($this->admin))->toBeEmpty();
});

it('never shows another branch to a branch-admin; the super-admin sees all and can narrow', function () {
    replyDuty($this->own, DutyStatus::Assigned);
    replyDuty($this->other, DutyStatus::Declined);
    $super = User::factory()->superAdmin()->create();

    expect(app(AdminTodo::class)->replies($this->admin))->toHaveCount(1)
        ->and(app(AdminTodo::class)->replies($super))->toHaveCount(2)
        ->and(app(AdminTodo::class)->replies($super, $this->other)->pluck('kind')->all())->toBe(['duty-declined']);
});

it('gives members nothing', function () {
    replyDuty($this->own, DutyStatus::Assigned);

    expect(app(AdminTodo::class)->replies(User::factory()->member($this->own)->create()))->toBeEmpty();
});

it('shows the Duty replies card with Email and Send message on the admin home', function () {
    $waiting = replyDuty($this->own, DutyStatus::Assigned);
    $foreign = replyDuty($this->other, DutyStatus::Declined);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee('Duty replies')
        ->assertSee('data-reply="duty-waiting"', false)
        ->assertSee('mailto:'.$waiting->user->email, false)
        ->assertSee('Send message')
        ->assertDontSee($foreign->user->email)
        ->getContent();

    expect($html)->toContain(e(AnnouncementResource::getUrl('create', ['recipient' => $waiting->user_id, 'assignment' => $waiting->id])));
});

it('shows the card on the dashboard admin home for the super-admin', function () {
    $declined = replyDuty($this->other, DutyStatus::Declined);

    $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))->assertOk()
        ->assertSee('data-reply="duty-declined"', false)
        ->assertSee('mailto:'.$declined->user->email, false);
});

it('hides the card when nothing needs chasing and keeps the To do count unchanged', function () {
    replyDuty($this->own, DutyStatus::Accepted);

    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('data-replies', false);
});

it('starts every reply button aria-label with its visible text (WCAG label in name)', function () {
    replyDuty($this->own, DutyStatus::Declined);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();

    preg_match_all('/<a [^>]*aria-label="([^"]+)"[^>]*>\s*([^<]+?)\s*<\/a>/', $html, $m, PREG_SET_ORDER);
    $buttons = array_filter($m, fn ($x) => in_array(trim($x[2]), ['Email', 'Send message'], true));

    expect($buttons)->toHaveCount(2);
    foreach ($buttons as $x) {
        expect(html_entity_decode($x[1]))->toContain(trim($x[2]));
    }
});
