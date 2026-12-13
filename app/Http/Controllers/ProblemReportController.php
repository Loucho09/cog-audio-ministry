<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProblemReportRequest;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\ProblemReported;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** "Report a problem" for signed-in members and admins. Saves the report and alerts the super-admins (bell and email). */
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
}
