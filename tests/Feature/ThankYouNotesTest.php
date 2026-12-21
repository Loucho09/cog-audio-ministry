<?php

use App\Enums\DutyStatus;
use App\Filament\Resources\ThankYouNotes\Pages\ListThankYouNotes;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\ThankYouNote;
use App\Models\User;
use App\Notifications\ThankYouNoteReceived;
use App\Services\ThankYouNotes;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * Thank-you notes and the branch Thanks wall (brain/Features/thank-you-notes.md).
 * Members thank someone they served with in the last 14 days; admins thank any member of their branch.
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
});

/** An event that started $daysAgo days ago where every given person served (accepted). */
function servedTogether(Branch $branch, array $people, float $daysAgo = 2, DutyStatus $status = DutyStatus::Accepted): Event
{
    $start = now()->subHours((int) round($daysAgo * 24));
    $event = Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    foreach ($people as $person) {
        DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $branch->id, 'user_id' => $person->id, 'status' => $status]);
    }

    return $event;
}

function thanksPair(Branch $branch): array
{
    return [User::factory()->member($branch)->create(), User::factory()->member($branch)->create()];
}

function noteFor(User $sender, User $recipient, array $extra = []): ThankYouNote
{
    return ThankYouNote::factory()->create(['branch_id' => $recipient->branch_id, 'sender_id' => $sender->id, 'recipient_id' => $recipient->id] + $extra);
}

describe('who can thank whom', function () {
    it('lets a member thank someone they served with in the last 14 days', function () {
        [$ana, $ben] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana, $ben], 3);

        expect(app(ThankYouNotes::class)->canThank($ana, $ben))->toBeTrue();
    });

    it('needs both to have served the same event', function () {
        [$ana, $ben] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana], 3);
        servedTogether($this->branch, [$ben], 3);

        expect(app(ThankYouNotes::class)->canThank($ana, $ben))->toBeFalse();
    });

    it('needs both duties to be accepted', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $event = servedTogether($this->branch, [$ana], 3);
        DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'user_id' => $ben->id, 'status' => DutyStatus::Declined]);

        expect(app(ThankYouNotes::class)->canThank($ana, $ben))->toBeFalse();
    });

    it('closes after 14 days and before the event starts', function () {
        [$ana, $ben] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana, $ben], 15);
        servedTogether($this->branch, [$ana, $ben], -1);

        expect(app(ThankYouNotes::class)->canThank($ana, $ben))->toBeFalse();
    });

    it('never lets anyone thank themselves', function () {
        [$ana] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana], 2);
        $super = User::factory()->superAdmin()->create(['branch_id' => $this->branch->id]);

        expect(app(ThankYouNotes::class)->canThank($ana, $ana))->toBeFalse()
            ->and($super->can('create', [ThankYouNote::class, $super]))->toBeFalse();
    });

    it('lets a branch admin thank any member of their branch, not another branch', function () {
        $admin = User::factory()->branchAdmin($this->branch)->create();
        $mine = User::factory()->member($this->branch)->create();
        $foreign = User::factory()->member($this->other)->create();

        expect($admin->can('create', [ThankYouNote::class, $mine]))->toBeTrue()
            ->and($admin->can('create', [ThankYouNote::class, $foreign]))->toBeFalse();
    });

    it('lets the super-admin thank a member of any branch, but not another admin', function () {
        $super = User::factory()->superAdmin()->create();

        expect($super->can('create', [ThankYouNote::class, User::factory()->member($this->other)->create()]))->toBeTrue()
            ->and($super->can('create', [ThankYouNote::class, User::factory()->branchAdmin($this->other)->create()]))->toBeFalse();
    });

    it('refuses a note to someone the member did not serve with', function () {
        [$ana, $ben] = thanksPair($this->branch);

        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => 'Thanks!'])->assertForbidden();
        $this->actingAs($ana)->get(route('thanks.create', ['to' => $ben->id]))->assertForbidden();
        expect(ThankYouNote::count())->toBe(0);
    });
});

describe('sending', function () {
    it('saves the note with the shared event and tells the recipient in Alerts only', function () {
        Notification::fake();
        [$ana, $ben] = thanksPair($this->branch);
        $event = servedTogether($this->branch, [$ana, $ben], 2);

        $this->actingAs($ana)->get(route('thanks.create', ['to' => $ben->id, 'event' => $event->id]))
            ->assertOk()->assertSee($ben->name)->assertSee('maxlength="280"', false);

        $this->actingAs($ana)
            ->post(route('thanks.store'), ['to' => $ben->id, 'event' => $event->id, 'body' => '  Thank you for fixing the mic so fast.  '])
            ->assertRedirect(route('member.page', 'branch'));

        $note = ThankYouNote::sole();
        expect($note->body)->toBe('Thank you for fixing the mic so fast.')
            ->and($note->event_id)->toBe($event->id)
            ->and($note->branch_id)->toBe($this->branch->id)
            ->and($note->sender_id)->toBe($ana->id);

        Notification::assertSentTo($ben, ThankYouNoteReceived::class, function ($notification, array $channels) use ($ana, $ben) {
            return $channels === ['database']
                && str_contains($notification->toArray($ben)['message'], $ana->name)
                && $notification->toArray($ben)['url'] === route('member.page', 'branch').'#thanks-heading';
        });
        Notification::assertNotSentTo($ana, ThankYouNoteReceived::class);
    });

    it('needs a note of at most 280 characters', function () {
        [$ana, $ben] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana, $ben]);

        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => '   '])->assertSessionHasErrors('body');
        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => str_repeat('a', 281)])->assertSessionHasErrors('body');
        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => str_repeat('a', 280)])->assertSessionHasNoErrors();

        expect(ThankYouNote::count())->toBe(1);
    });

    it('ignores an event the two did not share', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $shared = servedTogether($this->branch, [$ana, $ben]);
        $elsewhere = servedTogether($this->branch, [$ben], 1);

        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'event' => $elsewhere->id, 'body' => 'Thanks!']);

        expect(ThankYouNote::sole()->event_id)->toBe($shared->id);
    });

    it('allows 10 notes a day per sender', function () {
        Notification::fake();
        [$ana, $ben] = thanksPair($this->branch);
        servedTogether($this->branch, [$ana, $ben]);

        foreach (range(1, 10) as $i) {
            $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => "Thanks {$i}"])->assertSessionHasNoErrors();
        }

        $this->actingAs($ana)->post(route('thanks.store'), ['to' => $ben->id, 'body' => 'One more'])->assertSessionHasErrors('body');

        expect(ThankYouNote::count())->toBe(10);
    });

    it('lets a branch admin say thanks from the Members list', function () {
        Notification::fake();
        Filament::setCurrentPanel('admin');
        $admin = User::factory()->branchAdmin($this->branch)->create();
        $member = User::factory()->member($this->branch)->create();
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->callTableAction('sayThanks', $member, data: ['body' => 'Thank you for serving every Sunday.'])
            ->assertHasNoTableActionErrors();

        expect(ThankYouNote::sole()->only(['sender_id', 'recipient_id', 'branch_id']))
            ->toBe(['sender_id' => $admin->id, 'recipient_id' => $member->id, 'branch_id' => $this->branch->id]);
        Notification::assertSentTo($member, ThankYouNoteReceived::class);
    });
});

describe('the wall and the home card', function () {
    it('shows the branch wall to members of that branch only, newest first', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $older = noteFor($ana, $ben, ['body' => 'Older thanks', 'created_at' => now()->subDay()]);
        noteFor($ben, $ana, ['body' => 'Newer thanks']);
        [$cara, $dan] = thanksPair($this->other);
        noteFor($cara, $dan, ['body' => 'Other branch thanks']);

        $html = noLeakMain($this->actingAs($ana)->get(route('member.page', 'branch'))->assertOk()->getContent());
        expect($html)->toContain('Thanks wall')
            ->and(strpos($html, 'Newer thanks'))->toBeLessThan(strpos($html, 'Older thanks'))
            ->and($html)->not->toContain('Other branch thanks');

        $other = noLeakMain($this->actingAs($cara)->get(route('member.page', 'branch'))->getContent());
        expect($other)->toContain('Other branch thanks')->not->toContain('Newer thanks');
    });

    it('pages the wall', function () {
        [$ana, $ben] = thanksPair($this->branch);
        foreach (range(1, 12) as $i) {
            noteFor($ana, $ben, ['body' => "Note number {$i}x", 'created_at' => now()->subMinutes(20 - $i)]);
        }

        $first = noLeakMain($this->actingAs($ben)->get(route('member.page', 'branch'))->getContent());
        $second = noLeakMain($this->actingAs($ben)->get(route('member.page', ['page' => 'branch', 'thanks' => 2]))->getContent());

        expect($first)->toContain('Note number 12x')->not->toContain('Note number 1x')
            ->and($second)->toContain('Note number 1x');
    });

    it('shows the newest thanks on the member home, without hidden ones', function () {
        [$ana, $ben] = thanksPair($this->branch);

        expect(noLeakMain($this->actingAs($ben)->get(route('dashboard'))->getContent()))->not->toContain('Thanks you got');

        noteFor($ana, $ben, ['body' => 'Shown thanks']);
        noteFor($ana, $ben, ['body' => 'Hidden thanks', 'hidden_at' => now(), 'hidden_by' => $ben->id]);

        $html = noLeakMain($this->actingAs($ben)->get(route('dashboard'))->getContent());
        expect($html)->toContain('Thanks you got')->toContain('Shown thanks')->not->toContain('Hidden thanks');
        expect(noLeakMain($this->actingAs($ben)->get(route('member.page', 'branch'))->getContent()))->not->toContain('Hidden thanks');
    });

    it('lists teammates to thank on My schedule', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $guest = DutyAssignment::factory()->guest()->create(['event_id' => servedTogether($this->branch, [$ana, $ben])->id, 'branch_id' => $this->branch->id]);

        $html = noLeakMain($this->actingAs($ana)->get(route('member.page', 'duties'))->getContent());

        expect($html)->toContain('Say thanks')->toContain(e($ben->name))->not->toContain(e($guest->guest_name))
            ->and($html)->toContain(e(route('thanks.create', ['to' => $ben->id, 'event' => $ben->dutyAssignments()->value('event_id')])));
    });
});

describe('moderation', function () {
    it('lets the recipient hide a note, and nobody else but an admin', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $note = noteFor($ana, $ben);
        $stranger = User::factory()->member($this->branch)->create();

        $this->actingAs($stranger)->post(route('thanks.hide', $note))->assertForbidden();
        $this->actingAs($ana)->post(route('thanks.hide', $note))->assertForbidden();
        $this->actingAs($ben)->post(route('thanks.hide', $note))->assertRedirect();

        expect($note->fresh()->hidden_at)->not->toBeNull()->and($note->fresh()->hidden_by)->toBe($ben->id);
    });

    it('lets the sender delete their own note only', function () {
        [$ana, $ben] = thanksPair($this->branch);
        $note = noteFor($ana, $ben);

        $this->actingAs($ben)->delete(route('thanks.destroy', $note))->assertForbidden();
        $this->actingAs(User::factory()->superAdmin()->create())->delete(route('thanks.destroy', $note))->assertForbidden();
        $this->actingAs($ana)->delete(route('thanks.destroy', $note))->assertRedirect();

        expect(ThankYouNote::count())->toBe(0);
    });

    it('shows a branch admin only own-branch notes and lets them hide and unhide', function () {
        Filament::setCurrentPanel('admin');
        [$ana, $ben] = thanksPair($this->branch);
        [$cara, $dan] = thanksPair($this->other);
        $mine = noteFor($ana, $ben);
        $foreign = noteFor($cara, $dan);
        $admin = User::factory()->branchAdmin($this->branch)->create();
        $this->actingAs($admin);

        Livewire::test(ListThankYouNotes::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$foreign])
            ->callTableAction('hide', $mine);

        expect($mine->fresh()->hidden_by)->toBe($admin->id);

        Livewire::test(ListThankYouNotes::class)->callTableAction('unhide', $mine);
        expect($mine->fresh()->hidden_at)->toBeNull()->and($mine->fresh()->hidden_by)->toBeNull();

        $this->get('/admin/thank-you-notes')->assertOk();
        expect($this->actingAs($ben)->get('/admin/thank-you-notes')->status())->not->toBe(200);
    });

    it('shows the super-admin every branch', function () {
        Filament::setCurrentPanel('admin');
        [$ana, $ben] = thanksPair($this->branch);
        [$cara, $dan] = thanksPair($this->other);
        $notes = [noteFor($ana, $ben), noteFor($cara, $dan)];
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListThankYouNotes::class)->assertCanSeeTableRecords($notes);
    });
});
