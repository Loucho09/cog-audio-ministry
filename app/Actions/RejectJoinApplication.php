<?php

namespace App\Actions;

use App\Exceptions\JoinApplicationReviewException;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\ApplicationNotThisTime;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

/**
 * Rejects a pending application. No email unless the reviewer chooses to send the kind "not this time" note
 * (brain/Features/applicant-emails.md).
 */
class RejectJoinApplication
{
    /**
     * @throws JoinApplicationReviewException
     * @throws AuthorizationException
     */
    public function handle(JoinApplication $application, User $reviewer, bool $sendNote = false): void
    {
        DB::transaction(function () use ($application, $reviewer, $sendNote): void {
            $locked = JoinApplication::query()->whereKey($application->getKey())->lockForUpdate()->firstOrFail();

            // Branch check first (no status condition), so outsiders learn nothing about status.
            Gate::forUser($reviewer)->authorize('view', $locked);

            if (! $locked->isPending()) {
                throw new JoinApplicationReviewException('This application has already been reviewed.');
            }

            Gate::forUser($reviewer)->authorize('reject', $locked);

            $locked->forceFill([
                'status' => JoinApplication::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ])->save();

            $application->setRawAttributes($locked->getAttributes(), true);

            if ($sendNote && filled($locked->email)) {
                // Queued after commit, so a rollback never sends mail.
                Notification::route('mail', $locked->email)->notify(new ApplicationNotThisTime($locked));
            }
        });
    }
}
