<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Notifications\DutiesAssigned;
use App\Support\LiveNotices;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

/*
| "You have 4 duties": one message for a batch of regular duties (brain/Features/regular-volunteers.md).
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create(['name' => 'Alpha', 'address' => null]);
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->duties = collect(range(3, 0))->map(function (int $week) { // last date first: the message sorts them
        $start = CarbonImmutable::parse('2026-12-06 19:30', 'Asia/Manila')->addWeeks($week);

        return DutyAssignment::factory()->create([
            'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id, 'user_id' => $this->member->id, 'status' => DutyStatus::Assigned,
            'event_id' => Event::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'starts_at' => $start, 'ends_at' => $start->addHours(2)])->id,
        ]);
    });
});

function sentMails(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->all();
}

test('one bell message and one email list every date, time and duty', function () {
    $this->member->notify(new DutiesAssigned($this->duties->pluck('id')->all()));

    $notice = $this->member->notifications()->sole();
    expect($notice->data['type'])->toBe('duties_assigned')
        ->and($notice->data['message'])->toBe('You have 4 duties')
        ->and($notice->data['duties'])->toHaveCount(4)
        ->and($notice->data['duties'][0]['starts_at'])->toBe('2026-12-06T19:30:00+08:00');

    expect(sentMails())->toHaveCount(1);
    $mail = sentMails()[0]->getOriginalMessage();
    expect($mail->getSubject())->toBe('You have 4 duties')
        ->and($mail->getHtmlBody())->toContain('Hello Ana Cruz', 'Sun, Dec 6', 'Sun, Dec 27', '7:30 PM · Sound · Sunday Service', 'Alpha', route('dashboard'));

    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()
        ->assertSeeText(['You have 4 duties', 'Sun, Dec 6, 7:30 PM · Sound', 'Sun, Dec 27, 7:30 PM · Sound', 'and 1 more']);
    expect(app(LiveNotices::class)->since($this->member, null)['items'][0])
        ->title->toBe('You have 4 duties')
        ->text->toBe('First: Sun, Dec 6, 7:30 PM · Sound');

    $this->post(route('notifications.read', $notice->id))->assertRedirect(route('dashboard'));
});

test('no email when the member turned duty emails off', function () {
    $this->member->forceFill(['email_notifications' => false])->save();

    $this->member->notify(new DutiesAssigned($this->duties->pluck('id')->all()));

    expect($this->member->notifications()->count())->toBe(1)->and(sentMails())->toBe([]);
});

test('duties removed, declined or given to someone else are left off, and an empty list is not sent', function () {
    $ids = $this->duties->pluck('id')->all();
    $this->duties[0]->delete();
    $this->duties[1]->update(['status' => DutyStatus::Declined]);
    $this->duties[2]->update(['user_id' => User::factory()->member($this->branch)->create()->id]);

    $this->member->notify(new DutiesAssigned($ids));

    $data = $this->member->notifications()->sole()->data;
    expect($data['message'])->toBe('You have 1 duty')
        ->and(array_column($data['duties'], 'assignment_id'))->toBe([$this->duties[3]->id]);

    $this->duties[3]->delete();
    $this->member->notify(new DutiesAssigned($ids));
    expect($this->member->notifications()->count())->toBe(1)->and(sentMails())->toHaveCount(1);
});

test('typed names cannot become links or HTML in the email', function () {
    $this->role->update(['name' => '[x](https://evil.test) <b>']);

    $this->member->notify(new DutiesAssigned($this->duties->pluck('id')->all()));

    expect(sentMails()[0]->getOriginalMessage()->getHtmlBody())->not->toContain('href="https://evil.test')->not->toContain('<b>');
});

test('it is written in the member\'s language', function () {
    $this->member->forceFill(['locale' => 'tl'])->save();

    $this->member->notify(new DutiesAssigned($this->duties->pluck('id')->all()));

    expect($this->member->notifications()->sole()->data['message'])->toBe('May 4 duty ka');
});
