<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProblemReportRequest;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\ProblemReported;
use App\Services\TicketFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** "Report a problem" for signed-in members and admins: send a report (the super-admins get the bell and an email), then follow it on My reports. */
class ProblemReportController extends Controller
{
    public function create(Request $request): View
    {
        $from = $request->query('from');

        return view('report-problem.create', [
            'page' => is_string($from) ? mb_substr($from, 0, 255) : null,
        ]);
    }

    public function store(StoreProblemReportRequest $request): RedirectResponse
    {
        $report = new ProblemReport([
            'message' => $request->validated('message'),
            'page_url' => $request->pagePath(),
        ]);
        $report->user_id = $request->user()->id;
        $report->save();

        try {
            $admins = User::role('super-admin')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new ProblemReported($report));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('problem-report.create')->with('status', 'problem-reported');
    }

    /** My reports: the member's own reports, newest first. */
    public function index(Request $request): View
    {
        return view('report-problem.index', [
            'reports' => ProblemReport::query()->whereBelongsTo($request->user())->latest()->latest('id')->paginate(15),
        ]);
    }

    /** One report with its status, resolution and activity. Only the member who sent it (others get a 404). */
    public function show(Request $request, int $report): View
    {
        $ticket = $this->own($request, $report);

        return view('report-problem.show', [
            'report' => $ticket->load(['events' => fn ($query) => $query->with('user:id,name')]),
        ]);
    }

    /** The member reopens a resolved, unresolved or closed report. */
    public function reopen(Request $request, int $report, TicketFlow $tickets): RedirectResponse
    {
        $ticket = $this->own($request, $report);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        abort_unless($ticket->canBeReopenedByMember(), 403);

        $tickets->reopenByMember($ticket, $request->user(), $data['note'] ?? null);

        return redirect()->route('problem-report.show', $ticket)->with('status', 'report-reopened');
    }

    private function own(Request $request, int $id): ProblemReport
    {
        return ProblemReport::query()->whereBelongsTo($request->user())->findOrFail($id);
    }
}
