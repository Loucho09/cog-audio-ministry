<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use Illuminate\Support\Str;

// V14 Overview (S6b): the /admin home (and the admin /dashboard, same partials) in the app look: 16px cards with the soft
// shadow, the pin as the one solid-blue hero, stat-tile numbers that count up, pills, and one entrance per page.

beforeEach(function () {
    $this->alpha = Branch::factory()->create(['name' => 'Alpha']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo']);
    $this->admin = User::factory()->branchAdmin($this->alpha)->create(['name' => 'Ada Admin']);
});

function v14Overview(string $html): string
{
    // The overview content only: the live pop-up stack (BODY_END) is a shared component restyled later.
    return Str::before(Str::after($html, 'data-admin-overview'), 'data-live-notices');
}

it('renders the overview as V14 app cards with pill tags and buttons', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->alpha->id, 'full_name' => 'Ana Applicant']);

    $html = v14Overview($this->actingAs($this->admin)->get('/admin')->assertOk()->getContent());

    expect($html)->not->toContain('rounded-console')
        ->and(Str::betweenFirst($html, 'data-todo-list', '>'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'data-services', '>'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'data-activity', '>'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'data-inbox="application"', '</li>'))->toContain('rounded-full')->toContain('Ana Applicant');
});

it('shows the stat boxes as lifting tiles whose real number is read out and counted up once', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->bravo->id]);

    $boxes = Str::betweenFirst($this->actingAs($this->admin)->get('/admin')->assertOk()->getContent(), 'data-boxes', '</section>');
    $first = Str::betweenFirst($boxes, '<a ', '</a>');

    expect(substr_count($boxes, 'app-lift'))->toBe(4)
        ->and(substr_count($boxes, 'data-enter'))->toBe(4)
        ->and($first)->toContain('<span class="sr-only">2</span><span aria-hidden="true" data-count-up="2">2</span>')
        ->and($boxes)->not->toContain('data-count-up="7"')->not->toContain('data-count-up="5"');
});

it('makes the pinned announcement the solid blue hero with a white Edit pill', function () {
    Announcement::factory()->pinned()->create(['branch_id' => $this->alpha->id, 'title' => 'Alpha hero notice']);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();
    $pin = Str::betweenFirst(Str::after($html, 'data-pinned='), '>', '</section>');

    expect(Str::betweenFirst(Str::after($html, 'data-pinned='), ' ', '>'))->toContain('data-enter')->toContain('rounded-card bg-button')->toContain('text-white')
        ->and($pin)->toContain('Alpha hero notice')
        ->and(Str::betweenFirst($pin, 'data-pin-actions', '</div>'))->toContain('bg-white font-bold text-button')->toContain('border-white/70');
});

it('gives the super-admin branch pills styled like the active admin nav pill', function () {
    $super = User::factory()->superAdmin()->create();

    $nav = Str::betweenFirst($this->actingAs($super)->get('/admin?branch='.$this->bravo->id)->assertOk()->getContent(), 'data-branch-switcher', '</nav>');

    expect($nav)->toContain('rounded-full')
        ->and(Str::betweenFirst(Str::after($nav, 'aria-current="true"'), 'class="', '</a>'))->toContain('bg-text font-semibold text-background')->toEndWith('>Bravo')
        ->and(substr_count($nav, 'aria-current="true"'))->toBe(1);
});

it('uses the same V14 markup on the admin /dashboard', function () {
    $html = v14Overview($this->actingAs($this->admin)->get('/admin')->getContent());
    $dash = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertViewIs('dashboard-admin')->getContent();

    expect($dash)->toContain('data-boxes')->toContain('data-count-up=')
        ->and(Str::betweenFirst($dash, 'data-todo-list', '>'))->toBe(Str::betweenFirst($html, 'data-todo-list', '>'));
});

it('loads the shared entrance CSS and the count-up script inside the Filament panel', function () {
    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('admin-motion')
        ->and(file_get_contents(resource_path('css/filament/admin-skin.css')))->toContain("@import '../app-motion.css';")
        ->and(file_get_contents(resource_path('css/app.css')))->toContain("@import './app-motion.css';")
        ->and(file_get_contents(resource_path('css/app-motion.css')))->toContain('prefers-reduced-motion: no-preference');
});

it('keeps the overview to admins and their own branch', function () {
    $member = User::factory()->member($this->alpha)->create();

    $this->actingAs($member)->get('/admin')->assertRedirect(route('dashboard'));
    $this->actingAs($this->admin)->get('/admin?branch='.$this->bravo->id)->assertForbidden();
    auth()->logout();
    $this->get('/admin')->assertRedirect('/admin/login');
});
