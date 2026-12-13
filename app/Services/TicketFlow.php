<?php

namespace App\Services;

use App\Models\ProblemReport;
use App\Models\ProblemReportEvent;
use App\Models\User;
use App\Notifications\ProblemReportUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Every change to a problem report ticket goes through here, so the status, the history and the bell stay in step for the admin and the
 * member. A ticket is never deleted: resolved, unresolved, closed and archived are statuses.
 */
class TicketFlow
{
    /** Admin moves a ticket to a new status, with an optional note (the resolution when resolved). The member hears about it. */
    public function move(ProblemReport $report, string $to, User $by, ?string $note = null): void
    {
        if (! in_array($to, ProblemReport::STATUSES, true)) {
            throw new InvalidArgumentException("Unknown ticket status [{$to}].");
        }

        $from = $report->status;
        $note = filled($note) ? trim($note) : null;

        if ($from === $to && $note === null) {
            return;
        }

        DB::transaction(function () use ($report, $from, $to, $by, $note): void {
            $report->status = $to;
            $report->status_changed_at = now();
            $report->resolved_at = $to === ProblemReport::RESOLVED ? now() : ($to === ProblemReport::OPEN || $to === ProblemReport::IN_PROGRESS || $to === ProblemReport::UNRESOLVED ? null : $report->resolved_at);
            if ($to === ProblemReport::RESOLVED && $note !== null) {
                $report->resolution = $note;
            }
            $report->save();

            $this->record($report, $by, ProblemReportEvent::STATUS, $from, $to, $note);
        });

        $this->tellMember($report, $by, ProblemReportUpdated::STATUS);
    }

    /** Admin reply. The member hears about it. */
    public function reply(ProblemReport $report, User $by, string $body): void
    {
        $this->record($report, $by, ProblemReportEvent::REPLY, null, null, trim($body));
        $report->touch();

        $this->tellMember($report, $by, ProblemReportUpdated::REPLY);
    }

    /** The member who sent it asks again, with an optional note. The super-admins hear about it. */
    public function reopenByMember(ProblemReport $report, User $member, ?string $note = null): void
    {
        $from = $report->status;
        $note = filled($note) ? trim($note) : null;

        DB::transaction(function () use ($report, $from, $member, $note): void {
            $report->status = ProblemReport::OPEN;
            $report->status_changed_at = now();
            $report->resolved_at = null;
            $report->save();

            $this->record($report, $member, ProblemReportEvent::REOPENED, $from, ProblemReport::OPEN, $note);
        });

        rescue(function () use ($report, $member): void {
            $admins = User::role('super-admin')->whereKeyNot($member->id)->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new ProblemReportUpdated($report, ProblemReportUpdated::REOPENED, forAdmin: true));
            }
        });
    }

    private function record(ProblemReport $report, User $by, string $type, ?string $from, ?string $to, ?string $body): void
    {
        $event = new ProblemReportEvent(['type' => $type, 'from_status' => $from, 'to_status' => $to, 'body' => $body]);
        $event->user_id = $by->id;
        $report->events()->save($event);
    }

    /** The bell (and phone, if turned on) for the member who sent it. Not when they changed it themselves, and never by email. */
    private function tellMember(ProblemReport $report, User $by, string $kind): void
    {
        $member = $report->user;

        if ($member === null || $member->is($by)) {
            return;
        }

        rescue(fn () => $member->notify(new ProblemReportUpdated($report, $kind)));
    }
}
