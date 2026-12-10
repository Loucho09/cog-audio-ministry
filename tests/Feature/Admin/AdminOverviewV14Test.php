<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use Illuminate\Support\Str;

// The /admin home (and the admin /dashboard, same partials) in the accounts Platinum look (S4): line-only cards, white number boxes that
// count up, faders, outline pills, and one entrance per page. The look itself is resources/css/admin-overview.css.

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

it('renders the overview as line-only cards, without the old filled and shadowed ones', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->alpha->id, 'full_name' => 'Ana Applicant']);

    $html = v14Overview($this->actingAs($this->admin)->get('/admin')->assertOk()->getContent());

    expect($html)->not->toContain('rounded-console')->not->toContain('rounded-card')->not->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'data-todo-list', '>'))->toContain('ov-card ov-half')
        ->and(Str::betweenFirst($html, 'data-services', '>'))->toContain('ov-card ov-half')
        ->and(Str::betweenFirst($html, 'data-activity', '>'))->toContain('ov-card ov-third')
        ->and(Str::betweenFirst($html, 'aria-labelledby="pinned-heading"', '>'))->toContain('ov-card ov-two-thirds')
        ->and(Str::betweenFirst($html, 'data-inbox="application"', '</li>'))->toContain('ov-btn')->toContain('Ana Applicant');

    $css = file_get_contents(resource_path('css/admin-overview.css'));
    $card = Str::betweenFirst($css, '.ov .ov-card {', '}');
    expect($card)->toContain('border: 1px solid')->toContain('border-radius: 1.75rem')->not->toContain('background')->not->toContain('shadow')
        ->and(Str::betweenFirst($css, '.ov .ov-box {', '}'))->toContain('border-radius: 1.75rem')->toContain('background-color: rgb(var(--color-surface))')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0)
        ->and($css)->not->toContain('gradient(')->not->toContain('box-shadow');
});

it('puts the parts in the order of the design', function () {
    // The branch switcher (super admin only) sits right under the header; Duty replies come last.
    $event = Event::factory()->create(['branch_id' => $this->alpha->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->alpha->id, 'status' => DutyStatus::Declined,
        'user_id' => User::factory()->member($this->alpha)->create()->id]);

    foreach (['/admin', '/dashboard'] as $url) {
        $this->actingAs(User::factory()->superAdmin()->create())->get($url)->assertOk()->assertSeeInOrder([
            'class="cog-head"', 'data-branch-switcher', 'data-boxes', 'data-todo-list', 'data-services', 'data-activity', 'id="pinned-heading"', 'data-replies',
        ], false);
    }
});

it('shows the number boxes as lifting links whose real number is read out and counted up once', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->bravo->id]);

    $boxes = Str::betweenFirst($this->actingAs($this->admin)->get('/admin')->assertOk()->getContent(), 'data-boxes', '</section>');
    $first = Str::betweenFirst($boxes, '<a ', '</a>');

    expect(substr_count($boxes, 'app-lift'))->toBe(4)
        ->and(substr_count($boxes, 'data-enter'))->toBe(4)
        ->and($first)->toContain('<span class="sr-only">2</span><span aria-hidden="true" data-count-up="2">2</span>')
        ->and($boxes)->not->toContain('data-count-up="7"')->not->toContain('data-count-up="5"');
});

it('shows the pin as a card like the others, with Edit and Unpin as two equal buttons', function () {
    Announcement::factory()->pinned()->create(['branch_id' => $this->alpha->id, 'title' => 'Alpha hero notice', 'body' => 'Bring <b>tape</b>.']);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();
    $pin = Str::betweenFirst(Str::after($html, 'data-pinned='), '>', '</section>');

    expect(Str::betweenFirst(Str::after($html, 'data-pinned='), ' ', '>'))->toContain('data-enter')->toContain('ov-card')->not->toContain('bg-button')
        ->and($pin)->toContain('Alpha hero notice')->toContain('Bring &lt;b&gt;tape&lt;/b&gt;.')->toContain('Seen by 0 of 0')
        ->and(Str::betweenFirst($pin, 'data-pin-actions', '</div>'))->toContain('ov-pair')->toContain('>Edit</a>')->toContain('Unpin')->not->toContain('ov-btn-main')
        ->and(substr_count(Str::betweenFirst($pin, 'data-pin-actions', '</div>'), 'ov-btn'))->toBe(2);
});

it('gives the super-admin same-size branch pills, only the current one filled', function () {
    $super = User::factory()->superAdmin()->create();

    $nav = Str::betweenFirst($this->actingAs($super)->get('/admin?branch='.$this->bravo->id)->assertOk()->getContent(), 'data-branch-switcher', '</nav>');

    expect(substr_count($nav, 'class="ov-btn'))->toBe(3)
        ->and(substr_count($nav, 'ov-btn-main'))->toBe(1)
        ->and(Str::betweenFirst(Str::after($nav, 'aria-current="true"'), 'class="', '</a>'))->toContain('ov-btn-main')->toEndWith('>Bravo')
        ->and(substr_count($nav, 'aria-current="true"'))->toBe(1);
});

it('uses the same markup on the admin /dashboard', function () {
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
    $this->get('/admin')->assertRedirect('/login');
});
