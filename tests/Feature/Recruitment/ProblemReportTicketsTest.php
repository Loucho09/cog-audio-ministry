<?php

use App\Filament\Resources\ProblemReports\Pages\ListProblemReports;
use App\Filament\Resources\ProblemReports\Pages\ViewProblemReport;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Models\Branch;
use App\Models\ProblemReport;
use App\Models\ProblemReportEvent;
use App\Models\User;
use App\Notifications\ProblemReportUpdated;
use App\Services\TicketFlow;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->member = User::factory()->member($this->branch = Branch::factory()->create())->create(['name' => 'Ana Reyes']);
    $this->super = User::factory()->superAdmin()->create(['name' => 'Pastor Admin']);
    $this->report = new ProblemReport(['message' => 'The scanner will not open.', 'page_url' => '/scan']);
    $this->report->user_id = $this->member->id;
    $this->report->save();
});

it('starts a new report as open and active', function () {
    expect($this->report->fresh()->status)->toBe(ProblemReport::OPEN)
        ->and(ProblemReport::query()->active()->count())->toBe(1)
        ->and($this->report->number())->toBe('#'.$this->report->id);
});

it('moves a ticket through its statuses, keeps it, records history and tells the member each time', function () {
    $flow = app(TicketFlow::class);

    $flow->move($this->report, ProblemReport::IN_PROGRESS, $this->super);
    $flow->move($this->report, ProblemReport::RESOLVED, $this->super, 'Restarted the scanner service.');
    $report = $this->report->fresh();

    expect($report->status)->toBe(ProblemReport::RESOLVED)
        ->and($report->resolved_at)->not->toBeNull()
        ->and($report->resolution)->toBe('Restarted the scanner service.')
        ->and($report->status_changed_at)->not->toBeNull()
        ->and($report->events()->pluck('to_status')->all())->toBe([ProblemReport::IN_PROGRESS, ProblemReport::RESOLVED]);

    $flow->move($report, ProblemReport::UNRESOLVED, $this->super, 'It came back.');
    $flow->move($report->fresh(), ProblemReport::ARCHIVED, $this->super);

    expect(ProblemReport::query()->count())->toBe(1)
        ->and($report->fresh()->status)->toBe(ProblemReport::ARCHIVED)
        ->and(ProblemReportEvent::query()->count())->toBe(4);

    Notification::assertSentToTimes($this->member, ProblemReportUpdated::class, 4);
    Notification::assertNotSentTo($this->super, ProblemReportUpdated::class);
});

it('clears the fixed time when a resolved ticket goes back to unresolved', function () {
    $flow = app(TicketFlow::class);
    $flow->move($this->report, ProblemReport::RESOLVED, $this->super);
    $flow->move($this->report->fresh(), ProblemReport::UNRESOLVED, $this->super, 'Not fixed yet.');

    expect($this->report->fresh()->resolved_at)->toBeNull()
        ->and($this->report->fresh()->events->last()->body)->toBe('Not fixed yet.');
});

it('rejects an unknown status', function () {
    app(TicketFlow::class)->move($this->report, 'deleted', $this->super);
})->throws(InvalidArgumentException::class);

it('records an admin reply and tells the member in the bell, linked to their report', function () {
    app(TicketFlow::class)->reply($this->report, $this->super, 'Can you send a photo?');

    expect($this->report->events()->sole()->type)->toBe(ProblemReportEvent::REPLY);
    Notification::assertSentTo($this->member, ProblemReportUpdated::class, function ($n) {
        $data = $n->toArray($this->member);

        return $n->via($this->member) === ['database']
            && $data['type'] === 'problem_report'
            && $data['url'] === route('problem-report.show', $this->report, absolute: false)
            && str_contains($data['message'], 'replied');
    });
});

it('shows a member only their own reports, with status, replies and the activity', function () {
    app(TicketFlow::class)->reply($this->report, $this->super, 'Can you send a photo?');
    app(TicketFlow::class)->move($this->report, ProblemReport::RESOLVED, $this->super, 'Restarted the scanner service.');

    $this->actingAs($this->member)->get(route('problem-report.index'))->assertOk()
        ->assertSee('The scanner will not open.')->assertSee('Resolved');

    $this->actingAs($this->member)->get(route('problem-report.show', $this->report))->assertOk()
        ->assertSee('Can you send a photo?')->assertSee('Restarted the scanner service.')
        ->assertSee('How it was fixed')->assertSee('Reopen report')
        ->assertDontSee('Pastor Admin');

    $other = User::factory()->member($this->branch)->create();
    $this->actingAs($other)->get(route('problem-report.show', $this->report))->assertNotFound();
    $this->actingAs($other)->post(route('problem-report.reopen', $this->report))->assertNotFound();
    $this->actingAs($other)->get(route('problem-report.index'))->assertOk()->assertDontSee('The scanner will not open.');
});

it('lets a member reopen a resolved or unresolved report and alerts the super-admins', function () {
    app(TicketFlow::class)->move($this->report, ProblemReport::UNRESOLVED, $this->super, 'Need more time.');

    $this->actingAs($this->member)
        ->post(route('problem-report.reopen', $this->report), ['note' => 'Still broken on Sunday.'])
        ->assertRedirect(route('problem-report.show', $this->report));

    $report = $this->report->fresh();
    expect($report->status)->toBe(ProblemReport::OPEN)
        ->and($report->events->last()->type)->toBe(ProblemReportEvent::REOPENED)
        ->and($report->events->last()->body)->toBe('Still broken on Sunday.');

    Notification::assertSentTo($this->super, ProblemReportUpdated::class, function ($n) {
        return $n->toArray($this->super)['url'] === ProblemReportResource::getUrl('view', ['record' => $this->report], isAbsolute: false, panel: 'admin');
    });
});

it('does not let a member reopen a ticket that is still open', function () {
    $this->actingAs($this->member)->post(route('problem-report.reopen', $this->report))->assertForbidden();
    $this->actingAs($this->member)->get(route('problem-report.show', $this->report))->assertOk()->assertDontSee('Reopen report');
});

it('keeps the my reports pages behind sign-in', function () {
    $this->get(route('problem-report.index'))->assertRedirect();
    $this->get(route('problem-report.show', $this->report))->assertRedirect();
});

it('gives super-admins status tabs, summary cards and filters', function () {
    $this->actingAs($this->super);

    $done = new ProblemReport(['message' => 'Old fixed problem']);
    $done->user_id = $this->member->id;
    $done->save();
    app(TicketFlow::class)->move($done, ProblemReport::RESOLVED, $this->super);

    Livewire::test(ListProblemReports::class)
        ->assertCanSeeTableRecords([$this->report])
        ->assertCanNotSeeTableRecords([$done])
        ->set('activeTab', 'resolved')
        ->assertCanSeeTableRecords([$done])
        ->assertCanNotSeeTableRecords([$this->report])
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$this->report, $done])
        ->searchTable('scanner')
        ->assertCanSeeTableRecords([$this->report])
        ->assertCanNotSeeTableRecords([$done]);

    $this->get('/admin/problem-reports')->assertOk()->assertSee('In progress')->assertSee('Closed and archived');
    expect(ProblemReportResource::getNavigationBadge())->toBe('1');
});

it('lets a super-admin reply, start, resolve with notes, close and archive from the ticket page', function () {
    $this->actingAs($this->super);

    Livewire::test(ViewProblemReport::class, ['record' => $this->report->getRouteKey()])
        ->assertOk()
        ->callAction('reply', ['body' => 'Looking into it.'])
        ->assertHasNoActionErrors()
        ->callAction('start', ['note' => null])
        ->callAction('resolve', ['resolution' => 'Restarted the scanner service.']);

    $report = $this->report->fresh();
    expect($report->status)->toBe(ProblemReport::RESOLVED)
        ->and($report->resolution)->toBe('Restarted the scanner service.');

    Livewire::test(ViewProblemReport::class, ['record' => $report->getRouteKey()])
        ->assertSee('Looking into it.')
        ->callAction('close', ['note' => null]);
    expect($report->fresh()->status)->toBe(ProblemReport::CLOSED);

    Livewire::test(ViewProblemReport::class, ['record' => $report->getRouteKey()])
        ->callAction('archive', ['note' => null]);
    expect($report->fresh()->status)->toBe(ProblemReport::ARCHIVED)
        ->and(ProblemReport::query()->whereKey($report->id)->exists())->toBeTrue();

    Livewire::test(ViewProblemReport::class, ['record' => $report->getRouteKey()])
        ->callAction('reopen', ['note' => null]);
    expect($report->fresh()->status)->toBe(ProblemReport::OPEN);
});

it('needs a note to mark a ticket unresolved', function () {
    $this->actingAs($this->super);

    Livewire::test(ViewProblemReport::class, ['record' => $this->report->getRouteKey()])
        ->callAction('unresolve', ['note' => ''])
        ->assertHasActionErrors(['note' => 'required']);

    expect($this->report->fresh()->status)->toBe(ProblemReport::OPEN);
});
