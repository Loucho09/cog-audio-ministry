<?php

use App\Models\Branch;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\Service;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use App\Notifications\NewJoinApplication;
use App\Support\JoinFormOptions;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

// Try-a-Sunday: an applicant can pick one service to visit first (brain/Features/try-a-sunday-visit.md).

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    RateLimiter::clear('join:ack-day');
    RateLimiter::clear('join:notify-day');
    $this->seed(RoleSeeder::class);
    $this->travelTo(Carbon::parse('2026-12-07 09:00', config('app.timezone'))); // a Monday
    $this->branch = Branch::factory()->create(['is_main' => true]);
    $this->service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '07:30:00']);
});

function visitJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Ana Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'none',
        'contact_number' => '09171234567', 'email' => 'ana@example.com', 'branch_id' => test()->branch->id,
        'facebook_url' => 'https://www.facebook.com/ana.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('saves the service to visit and puts it in both emails', function () {
    Notification::fake();

    $this->post('/join', visitJoin(['visit_service_id' => $this->service->id]))->assertSessionHasNoErrors();

    $application = JoinApplication::sole();
    expect($application->visit_service_id)->toBe($this->service->id)
        ->and($application->visitLabel())->toBe('Sunday Service · Sun, Dec 13, 7:30 AM');

    Notification::assertSentOnDemand(ApplicationReceived::class, function ($n, $channels, AnonymousNotifiable $to) {
        return in_array(['label' => 'Visit first', 'value' => 'Sunday Service · Sun, Dec 13, 7:30 AM'], $n->toMail($to)->facts, true);
    });
    Notification::assertSentTimes(NewJoinApplication::class, 1);
    Notification::assertSentOnDemand(NewJoinApplication::class, function ($n, $channels, $to) {
        return in_array(['label' => 'Wants to visit first', 'value' => 'Sunday Service · Sun, Dec 13, 7:30 AM'], $n->toMail($to)->facts, true);
    });
});

it('keeps the visit optional and leaves it out of the emails', function () {
    Notification::fake();

    $this->post('/join', visitJoin())->assertSessionHasNoErrors();

    expect(JoinApplication::sole()->visit_service_id)->toBeNull()->and(JoinApplication::sole()->visitLabel())->toBeNull();
    Notification::assertSentOnDemand(ApplicationReceived::class, fn ($n, $c, AnonymousNotifiable $to) => collect($n->toMail($to)->facts)->doesntContain('label', 'Visit first'));
});

it('refuses a service of another church or one that is paused', function () {
    Notification::fake();
    $other = Service::factory()->create();
    $paused = Service::factory()->create(['branch_id' => $this->branch->id, 'is_active' => false]);

    $this->post('/join', visitJoin(['visit_service_id' => $other->id]))->assertSessionHasErrors('visit_service_id');
    $this->post('/join', visitJoin(['visit_service_id' => $paused->id]))->assertSessionHasErrors('visit_service_id');

    expect(JoinApplication::count())->toBe(0);
});

it('shows the visitor on that service on the week board, and only there', function () {
    JoinApplication::factory()->create(['branch_id' => $this->branch->id, 'full_name' => 'Ana Cruz', 'visit_service_id' => $this->service->id]);
    JoinApplication::factory()->create(['branch_id' => $this->branch->id, 'full_name' => 'Rejected Person', 'visit_service_id' => $this->service->id, 'status' => JoinApplication::STATUS_REJECTED]);
    $start = Carbon::parse('2026-12-13 07:30', config('app.timezone'));
    Event::factory()->create(['branch_id' => $this->branch->id, 'service_id' => $this->service->id, 'name' => 'Sunday Service', 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $html = $this->actingAs($admin)->get(route('roster.board'))->assertOk()->getContent();
    expect($html)->toContain('Visiting: Ana Cruz')->not->toContain('Rejected Person');

    $next = $this->actingAs($admin)->get(route('roster.board', ['week' => '2026-12-14']))->assertOk()->getContent();
    expect($next)->not->toContain('Visiting: Ana Cruz');
});

it('offers the visit choice on the join page', function () {
    $this->get(route('join.create'))->assertOk()
        ->assertSee('id="join-visit_service_id"', false)
        ->assertSee("No, I'm ready to join", false);
});

it('offers every church its own services and saves a visit at a church that is not the main one', function () {
    Notification::fake();
    $trece = Branch::factory()->create(['name' => 'COG Trece', 'is_main' => false]);
    $treceService = Service::factory()->create(['branch_id' => $trece->id, 'name' => 'Trece Worship', 'day_of_week' => 0, 'start_time' => '09:00:00']);

    expect(collect(JoinFormOptions::services())->pluck('branch_id', 'id')->all())
        ->toBe([$this->service->id => $this->branch->id, $treceService->id => $trece->id]);
    $this->get('/')->assertOk()->assertSee('Trece Worship', false);

    $this->post('/join', visitJoin(['branch_id' => $trece->id, 'visit_service_id' => $treceService->id, 'available_services' => [$treceService->id]]))
        ->assertSessionHasNoErrors();
    expect(JoinApplication::sole()->visitLabel())->toBe('Trece Worship · Sun, Dec 13, 9:00 AM');
});

it('falls back to the ministry Facebook page when the setting is empty', function () {
    expect(config('ministry.facebook_url'))->toBe('https://www.facebook.com/COGAudioDasma');
});
