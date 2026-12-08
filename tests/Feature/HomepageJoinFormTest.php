<?php

use App\Enums\JoinExperience;
use App\Enums\JoinRole;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->dasma = Branch::factory()->create(['name' => 'COG Dasmariñas', 'slug' => 'dasma', 'is_main' => true]);
    $this->trece = Branch::factory()->create(['name' => 'COG Trece', 'slug' => 'trece', 'is_main' => false]);
    $this->service = Service::factory()->create(['branch_id' => $this->dasma->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '07:30:00', 'is_active' => true]);
    $this->hidden = Service::factory()->create(['branch_id' => $this->dasma->id, 'name' => 'Paused Service', 'day_of_week' => 2, 'start_time' => '18:00:00', 'is_active' => false]);
});

it('renders the three steps, the apply button and the role chips in the join section', function () {
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['Step 1', 'Pick your church and send the form.', 'Step 2', 'Your branch admin reviews it.', 'Step 3', 'Get your account and first duty.'] as $text) {
        expect($html)->toContain($text);
    }
    foreach (JoinRole::cases() as $role) {
        // Chips are toggle buttons (aria-pressed) that preselect the role and open the form.
        expect($html)->toContain('data-role-chip="'.$role->value.'"')->toContain(e($role->label()));
    }
    expect($html)->toContain('aria-pressed=');
    expect($html)->not->toContain('Signal')->and($html)->toContain('Apply to join');
});

it('renders the three-step form with role cards, churches, services and experience levels', function () {
    $html = $this->get('/')->assertOk()->getContent();

    foreach ([1, 2, 3] as $step) {
        expect($html)->toContain('data-step="'.$step.'"');
    }
    expect($html)
        ->toContain('name="roles[]"')
        ->toContain('Dasma · Marilag')
        ->toContain('COG Trece')
        ->toContain('Sunday · 7:30 AM · Sunday Service')
        ->not->toContain('Paused Service')
        ->toContain('name="consent"')
        ->toContain('name="website"');

    foreach (JoinExperience::cases() as $level) {
        expect($html)->toContain($level->label());
    }
    // Multi-select role cards: one checkbox per role.
    expect(substr_count($html, 'name="roles[]"'))->toBe(count(JoinRole::cases()));
});

it('uses the same form on the join page and preselects the role from the URL', function () {
    $html = $this->get(route('join.create', ['role' => 'livestream']))->assertOk()->getContent();

    expect($html)->toContain('data-step="3"')->toContain('Dasma · Marilag')
        ->and($html)->toMatch('/name="roles\[\]" value="livestream"[^>]*checked/');
});

it('shows Coming soon for a missing Messenger link and address, and a working mailto', function () {
    config(['ministry.messenger_url' => null, 'ministry.address' => null, 'ministry.email' => 'hello@example.org']);

    $this->get('/')->assertOk()
        ->assertSee('Messenger: coming soon')
        ->assertSee('Address: coming soon')
        ->assertSee('mailto:hello@example.org', false)
        ->assertDontSee('<iframe', false);
});

it('never renders an empty or zero stat', function () {
    config(['ministry.years_serving' => null]);
    Branch::query()->delete();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-count="0"')->and($html)->not->toContain('Years serving');
});

it('shows a join application row in the bell and links it to the admin application view', function () {
    $admin = User::factory()->create();
    $note = $admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\NewJoinApplication',
        'data' => ['type' => 'join_application', 'application_id' => 42, 'branch_id' => $this->dasma->id, 'name' => 'Juan Dela Cruz', 'role' => 'Livestream', 'message' => 'Juan Dela Cruz applied to join COG Dasmariñas.'],
        'read_at' => null,
    ]);

    $this->actingAs($admin)->get(route('notifications.index'))->assertOk()
        ->assertSee('Juan Dela Cruz applied to join COG Dasmariñas.')
        ->assertSee('Wants to serve in: Livestream');

    $this->actingAs($admin)->post(route('notifications.read', $note->id))
        ->assertRedirect(JoinApplicationResource::getUrl('view', ['record' => 42], isAbsolute: false, panel: 'admin'));
    expect($note->fresh()->read_at)->not->toBeNull();
});

it('puts a visible add-to-calendar link on every service in the schedule', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain(route('services.calendar', $this->service))->and($html)->toContain('+ Add to calendar');
});

it('sets the homepage join form up lazily, but at once when the page came back with errors', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $scope = str($html)->match('/<div x-data="joinForm\([^>]*>/')->toString();
    expect($scope)->toContain('x-ignore')
        ->toContain('data-alpine-lazy="join:open"')
        ->toContain('data-alpine-lazy-hash="#join"')
        ->toContain('data-alpine-lazy-param="role"');

    // A failed no-JS submit comes back to the homepage with errors: the form must be ready to show them.
    $withErrors = $this->followingRedirects()->from('/')
        ->post(route('join.store'), ['email' => 'not-an-email'])
        ->assertOk()->getContent();
    expect($withErrors)->not->toContain('data-alpine-lazy="join:open"')
        ->and($withErrors)->toContain('x-data="joinForm(');
});
