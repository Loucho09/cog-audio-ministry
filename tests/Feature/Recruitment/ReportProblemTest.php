<?php

use App\Filament\Resources\ProblemReports\Pages\ListProblemReports;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Models\Branch;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\ProblemReported;
use App\Services\TicketFlow;
use Database\Seeders\RoleSeeder;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
});

it('lets a member report a problem and emails the super-admins', function () {
    $super = User::factory()->superAdmin()->create();
    $admin = User::factory()->branchAdmin($branch = Branch::factory()->create())->create();
    $member = User::factory()->member($branch)->create();

    $this->actingAs($member)->get(route('problem-report.create', ['from' => '/roster']))
        ->assertOk()->assertSee('Report a problem')->assertSee('value="/roster"', false);

    $this->actingAs($member)->post(route('problem-report.store'), [
        'message' => 'The roster page shows the wrong date.',
        'page' => '/roster',
    ])->assertRedirect(route('problem-report.create'))->assertSessionHas('status', 'problem-reported');

    $report = ProblemReport::sole();
    expect($report->user_id)->toBe($member->id)
        ->and($report->page_url)->toBe('/roster')
        ->and($report->resolved_at)->toBeNull();

    Notification::assertSentTo($super, ProblemReported::class);
    Notification::assertNotSentTo([$admin, $member], ProblemReported::class);
});

it('keeps only a path on this site', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->post(route('problem-report.store'), [
        'message' => 'Something broke here.',
        'page' => 'https://evil.test/phish',
    ]);

    expect(ProblemReport::sole()->page_url)->toBeNull();
});

it('needs a message and a login', function () {
    $this->post(route('problem-report.store'), ['message' => 'Hello there'])->assertRedirect(route('login'));

    $member = User::factory()->member(Branch::factory()->create())->create();
    $this->actingAs($member)->post(route('problem-report.store'), ['message' => ''])->assertSessionHasErrors('message');
    expect(ProblemReport::count())->toBe(0);
});

it('limits how often someone can report', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    foreach (range(1, 5) as $i) {
        $this->actingAs($member)->post(route('problem-report.store'), ['message' => "Problem number {$i}"])->assertRedirect();
    }
    $this->actingAs($member)->post(route('problem-report.store'), ['message' => 'One more problem'])->assertStatus(429);
});

it('shows reports only to the super-admin, who can mark them fixed', function () {
    $member = User::factory()->member($branch = Branch::factory()->create())->create();
    $report = new ProblemReport(['message' => 'Broken button']);
    $report->user_id = $member->id;
    $report->save();

    $this->actingAs(User::factory()->branchAdmin($branch)->create())->get('/admin/problem-reports')->assertForbidden();

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get('/admin/problem-reports')->assertOk()->assertSee('Broken button');

    Livewire::test(ListProblemReports::class)
        ->callTableAction('resolve', $report);

    expect($report->fresh()->resolved_at)->not->toBeNull()
        ->and($report->fresh()->status)->toBe(ProblemReport::RESOLVED);
});

it('links Report a problem from the member menu', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->get(route('settings.edit'))->assertOk()->assertSee('data-report-problem', false);
});

it('puts a new report in the super-admin bell, linked to the report, and counts open reports in the menu', function () {
    Notification::swap(new ChannelManager(app()));
    config(['queue.default' => 'sync']);

    $super = User::factory()->superAdmin()->create();
    $member = User::factory()->member($branch = Branch::factory()->create())->create(['name' => 'Ana Reyes']);
    $admin = User::factory()->branchAdmin($branch)->create();

    $this->actingAs($member)->post(route('problem-report.store'), ['message' => 'The scanner will not open.'])->assertRedirect();

    $report = ProblemReport::sole();
    $notice = $super->notifications()->sole();
    expect($notice->data['type'])->toBe('problem_report')
        ->and($notice->data['report_id'])->toBe($report->id)
        ->and($notice->data['message'])->toBe('Ana Reyes reported a problem.')
        ->and($admin->notifications()->count())->toBe(0)
        ->and($member->notifications()->count())->toBe(0);

    $this->actingAs($super)->get(route('notifications.live'))->assertOk()->assertJsonPath('unread', 1);
    $this->actingAs($super)->get(route('notifications.open', $notice->id))
        ->assertRedirect(ProblemReportResource::getUrl('view', ['record' => $report], isAbsolute: false, panel: 'admin'));

    $this->actingAs($super)->get('/admin/problem-reports')->assertOk()->assertSee('The scanner will not open.');
    expect(ProblemReportResource::getNavigationBadge())->toBe('1');

    app(TicketFlow::class)->move($report, ProblemReport::RESOLVED, $super);
    expect(ProblemReportResource::getNavigationBadge())->toBeNull();
});

it('skips the bell for someone who is no longer super-admin when it sends', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $report = new ProblemReport(['message' => 'Broken']);
    $report->user_id = $member->id;
    $report->save();

    $notice = new ProblemReported($report);
    expect($notice->via($member))->toBe(['database', 'mail'])
        ->and($notice->shouldSend($member, 'database'))->toBeFalse()
        ->and($notice->shouldSend(User::factory()->superAdmin()->create(), 'database'))->toBeTrue();
});
