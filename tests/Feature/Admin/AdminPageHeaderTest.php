<?php

use App\Filament\Pages\Reports;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\JoinApplications\Pages\ListJoinApplications;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\GalleryImage;
use App\Models\JoinApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * The admin page header (accounts Platinum S3): the big number left of the title, the small branch line, same-size buttons.
 * The number is the rows a list shows now; Overview shows the To do count; form pages have none.
 */

beforeEach(function () {
    $this->alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo Branch']);
    $this->admin = User::factory()->branchAdmin($this->alpha)->create(['name' => 'Alma Admin']);
    $this->super = User::factory()->superAdmin()->create();

    // Livewire::test skips the panel middleware that registers the header hook (real requests and updates always run it).
    Filament::bootCurrentPanel();
});

/** The numbers printed in page headers of this HTML. */
function headNumbers(string $html): array
{
    preg_match_all('/data-head-number="(\d+)"/', $html, $found);

    return array_map('intval', $found[1]);
}

it('shows a branch admin the number of their own branch only, and the super admin all branches', function () {
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(12)->create(['branch_id' => $this->bravo->id]);

    $html = $this->actingAs($this->admin)->get(JoinApplicationResource::getUrl('index'))->assertOk()->getContent();
    expect(headNumbers($html))->toBe([3])
        ->and($html)->toContain('<span aria-hidden="true">03</span>')
        ->toContain('3 items in this list')
        ->toContain('data-page-kicker>ALPHA BRANCH<');

    // 15 rows over two pages: the number is the whole list, not the rows on this page.
    $this->actingAs($this->super);
    expect(headNumbers(Livewire::test(ListJoinApplications::class)->html()))->toBe([15]);
});

it('follows the tab, the search and the filters of the list', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id, 'full_name' => 'Pending Person']);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->bravo->id, 'full_name' => 'Zacharias Only']);
    JoinApplication::factory()->count(4)->create(['branch_id' => $this->alpha->id, 'status' => JoinApplication::STATUS_REJECTED, 'full_name' => 'Past Person']);
    $this->actingAs($this->super);

    $page = Livewire::test(ListJoinApplications::class);
    expect(headNumbers($page->html()))->toBe([3])
        ->and(headNumbers($page->set('activeTab', 'rejected')->html()))->toBe([4])
        ->and(headNumbers($page->set('activeTab', 'all')->html()))->toBe([7])
        ->and(headNumbers($page->filterTable('branch_id', $this->bravo->id)->html()))->toBe([1])
        ->and(headNumbers($page->resetTableFilters()->searchTable('Zacharias')->html()))->toBe([1])
        ->and($page->html())->toContain('1 item in this list')
        ->and(headNumbers($page->searchTable('Nobody at all')->html()))->toBe([0])
        ->and($page->html())->toContain('<span aria-hidden="true">00</span>');
});

it('counts every row while a list is being reordered', function () {
    GalleryImage::factory()->count(12)->create(['branch_id' => $this->alpha->id]);
    $this->actingAs($this->super);

    expect(headNumbers(Livewire::test(ListGalleryImages::class)->call('toggleTableReordering')->html()))->toBe([12]);
});

it('asks the database for the list total only once', function () {
    $this->actingAs($this->super);
    $page = Livewire::test(ListUsers::class);

    $queries = collect();
    DB::listen(fn ($query) => $queries->push($query->sql));
    $page->searchTable('Alma');

    // Only the table's own paginator counts with the search in it; the tab badges count without it.
    expect(headNumbers($page->html()))->toBe([1])
        ->and($queries->filter(fn (string $sql) => str_contains($sql, 'count(*)') && str_contains($sql, 'like'))->count())->toBe(1);
});

it('prints one number, one branch line and one title on every list page', function (string $list) {
    $html = $this->actingAs($this->super)->get($list::getResource()::getUrl('index'))->assertOk()->getContent();

    expect(headNumbers($html))->toHaveCount(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('data-page-kicker>ALL BRANCHES<')->not->toContain('ADMIN · ');
})->with(fn () => collect(glob(__DIR__.'/../../../app/Filament/Resources/*/Pages/List*.php'))
    ->reject(fn (string $file) => str_contains($file, '/Events/')) // events live on the week board now (the list page redirects)
    ->mapWithKeys(function (string $file) {
        $resource = basename(dirname($file, 2));
        $class = "App\\Filament\\Resources\\{$resource}\\Pages\\".basename($file, '.php');

        return [$resource => [$class]];
    })->all());

it('prints no number on create, edit and view pages', function () {
    $application = JoinApplication::factory()->pending()->create(['branch_id' => $this->alpha->id]);

    foreach ([
        UserResource::getUrl('create'),
        UserResource::getUrl('edit', ['record' => $this->admin]),
        JoinApplicationResource::getUrl('view', ['record' => $application]),
    ] as $url) {
        $html = $this->actingAs($this->super)->get($url)->assertOk()->getContent();
        expect(headNumbers($html))->toBe([])->and($html)->toContain('fi-breadcrumbs');
    }
});

it('shows the To do count on the Overview, the same as the menu badge and the title', function (string $url) {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->bravo->id]);

    $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();

    expect(headNumbers($html))->toBe([2])
        ->and($html)->toContain('2 things need you today')
        ->toContain('data-page-kicker>ALPHA BRANCH<')
        ->toContain('Alma Admin · ')
        // The title says it in words, so the number is not read out a second time.
        ->not->toContain('cog-head-number-label');

    JoinApplication::query()->delete();
    $html = $this->actingAs($this->admin)->get($url)->assertOk()->getContent();
    expect(headNumbers($html))->toBe([0])->and($html)->toContain('You&#039;re all set today');
})->with(['/admin', '/dashboard']);

it('shows the duties of the chosen period on Reports, own branch only, and no number when the dates cannot be used', function () {
    foreach ([[$this->alpha, 2], [$this->bravo, 5]] as [$branch, $count]) {
        $event = Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => now()->startOfMonth()->addHours(9), 'ends_at' => now()->startOfMonth()->addHours(11)]);
        DutyAssignment::factory()->count($count)->create(['event_id' => $event->id, 'branch_id' => $branch->id]);
    }
    $this->actingAs($this->admin);

    $page = Livewire::test(Reports::class);
    expect(headNumbers($page->html()))->toBe([2])
        ->and(headNumbers($page->set('period', 'last_month')->html()))->toBe([0])
        ->and(headNumbers($page->set('period', 'custom')->html()))->toBe([]);
});

it('writes at least two digits, marks long numbers, and stops at 9999+', function (int $value, string $shown, int $digits) {
    expect(Blade::render('<x-admin-number :value="$value" />', ['value' => $value]))
        ->toContain('<span aria-hidden="true">'.$shown.'</span>')
        ->toContain('data-digits="'.$digits.'"');
})->with([[0, '00', 2], [5, '05', 2], [128, '128', 3], [9999, '9999', 4], [10000, '9999+', 5]]);

it('keeps guests and members away from the admin numbers', function () {
    $this->get(JoinApplicationResource::getUrl('index'))->assertRedirect('/login');

    $this->actingAs(User::factory()->member($this->alpha)->create());
    $this->get(JoinApplicationResource::getUrl('index'))->assertRedirect(route('dashboard'));

    // A member's home has no big number: it says how many duties wait for an answer in words (MemberHomePlatinumTest).
    $html = $this->get('/dashboard')->assertOk()->assertDontSee(JoinApplicationResource::getUrl('index'), false)->getContent();
    expect(headNumbers($html))->toBe([]);
});

it('keeps the header styles on tokens, in one file for the panel and the admin dashboard', function () {
    $css = file_get_contents(resource_path('css/admin-head.css'));

    expect(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0)
        ->and($css)->not->toContain('gradient(')->toContain('grid-auto-columns: minmax(0, 1fr)')
        ->and(file_get_contents(resource_path('css/account.css')))->toContain("@import './admin-head.css';")
        ->and(file_get_contents(resource_path('css/filament/admin-skin.css')))->toContain("@import '../admin-head.css';");
});
