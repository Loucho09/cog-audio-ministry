<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Services\AnnouncementPins;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateAnnouncement extends CreateRecord
{
    use ReturnsToResourceList;

    protected static string $resource = AnnouncementResource::class;

    /**
     * "Send message" from the admin home: ?recipient=<member id>&assignment=<duty id> prefills a pinned private message.
     * Ignored unless the admin may message that member; the duty must be visible to the admin and be that member's.
     */
    protected function afterFill(): void
    {
        $admin = auth()->user();
        $member = User::query()->find(request()->integer('recipient') ?: null);

        if ($member === null || ! Gate::forUser($admin)->allows('messageMember', [Announcement::class, $member])) {
            return;
        }

        $state = ['recipient_id' => $member->id, 'is_pinned' => true];

        if (AnnouncementResource::isSuperAdmin()) {
            $state['branch_id'] = $member->branch_id;
        }

        $duty = DutyAssignment::query()->visibleTo($admin)->with(['event', 'dutyRole'])
            ->whereKey(request()->integer('assignment') ?: null)
            ->where('user_id', $member->id)
            ->first();

        if ($duty !== null) {
            $when = $duty->event->starts_at->copy()->timezone(config('app.timezone'))->format('D, M j, g:i A');
            $state['title'] = __('terms.admin_form.duty_title', ['role' => $duty->dutyRole->name, 'when' => $when]);
            $state['body'] = AnnouncementResource::editorState(__('terms.admin_form.duty_body', [
                'name' => $member->name, 'role' => $duty->dutyRole->name, 'event' => $duty->event->name, 'when' => $when,
            ]));
        }

        $this->form->fill(array_merge($this->form->getRawState(), $state));
    }

    /** Branch, author and recipient are decided here on the server, never mass-assigned from the form. */
    protected function handleRecordCreation(array $data): Model
    {
        $data = AnnouncementResource::applyWhen(AnnouncementResource::forceBranch(AnnouncementResource::splitBody($data)));

        return DB::transaction(function () use ($data) {
            $announcement = new Announcement($data);
            $announcement->user_id = auth()->id();
            AnnouncementResource::applyRecipient($announcement, $this->data['recipient_id'] ?? null);
            $announcement->save();

            if (! empty($this->data['is_pinned'])) {
                $announcement = app(AnnouncementPins::class)->pin(auth()->user(), $announcement);
            }

            return $announcement;
        });
    }

    /** Published now: send the bell/email fan-out. Scheduled posts are picked up by announcements:publish-due. */
    protected function afterCreate(): void
    {
        if ($this->record->status() === Announcement::STATUS_LIVE) {
            NotifyAnnouncementRecipients::dispatch($this->record->id);
        }
    }
}
