<?php

use App\Jobs\SendPhonePush;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Factory;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\WebPushChannel;

require_once __DIR__.'/../../Support/phone-push.php';

beforeEach(fn () => pushReady());

/** A real bell + email notification for $user. */
function announceTo(User $user): void
{
    $post = Announcement::factory()->create(['branch_id' => $user->branch_id, 'title' => 'Practice moved', 'send_email' => true, 'publish_at' => now()->subMinute()]);
    $user->notify(new AnnouncementPosted($post));
}

test('every bell message is queued for the phones once, after it is saved', function () {
    config(['queue.default' => 'database']);
    Queue::fake([SendPhonePush::class]);
    $user = pushMember();

    DB::transaction(function () use ($user) {
        $user->notifyNow(new AnnouncementPosted(Announcement::factory()->create(['branch_id' => $user->branch_id, 'send_email' => true, 'publish_at' => now()->subMinute()])));
        Queue::assertNotPushed(SendPhonePush::class);
    });

    $id = $user->notifications()->sole()->id;
    Queue::assertPushed(SendPhonePush::class, 1);
    Queue::assertPushed(fn (SendPhonePush $job) => $job->noticeId === $id && $job->tries === 1 && $job->timeout < 90);
});

test('nothing is queued while the push keys are missing', function () {
    config(['queue.default' => 'database', 'webpush.vapid.private_key' => null]);
    Queue::fake([SendPhonePush::class]);
    $user = pushMember();
    $user->notifyNow(new AnnouncementPosted(Announcement::factory()->create(['branch_id' => $user->branch_id, 'publish_at' => now()->subMinute()])));

    expect($user->notifications()->count())->toBe(1);
    Queue::assertNothingPushed();
});

test('the job sends the message, and does nothing when it was deleted, read or its owner is gone', function () {
    $user = pushMember();
    push()->turnOn($user, phone());
    $run = fn (string $id) => app()->call([new SendPhonePush($id), 'handle']);

    $run(pushNote($user)->id);
    expect(pushed())->toHaveCount(1);

    $run('00000000-0000-4000-8000-000000000000');
    $run(pushNote($user, with: ['read_at' => now()])->id);
    $orphan = pushNote($user);
    DB::table('notifications')->where('id', $orphan->id)->update(['notifiable_id' => 999999]);
    $run($orphan->id);
    expect(pushed())->toHaveCount(1);
});

test('without a queue the phone message goes out after the page was answered, never before the email', function () {
    $order = [];
    Event::listen(MessageSent::class, function () use (&$order) {
        $order[] = 'email';
    });
    Http::swap(new Factory(app('events')));
    Http::fake(function () use (&$order) {
        $order[] = 'phone';

        return Http::response('', 201);
    });
    $user = pushMember();
    push()->turnOn($user, phone());

    announceTo($user);
    expect($order)->toBe(['email']);

    app()->terminate();
    expect($order)->toBe(['email', 'phone']);
});

test('the bell and the email survive any push failure', function (Closure $break) {
    $mails = 0;
    Event::listen(MessageSent::class, function () use (&$mails) {
        $mails++;
    });
    Exceptions::fake();
    $user = pushMember();
    push()->turnOn($user, phone());
    $break();

    announceTo($user);
    app()->terminate();

    expect($user->notifications()->count())->toBe(1)->and($mails)->toBe(1);
})->with([
    'push service down' => [function () {
        Http::swap(new Factory(app('events')));
        Http::fake(fn () => throw new RuntimeException('down'));
    }],
    'keys of the right size that do not work' => [fn () => app()->when(WebPushChannel::class)
        ->needs(WebPush::class)->give(fn () => throw new ErrorException('[VAPID] bad keys'))],
    'queue cannot be reached' => [function () {
        app()->instance(Dispatcher::class, Mockery::mock(app(Dispatcher::class))->shouldReceive('dispatchAfterResponse')->once()->andThrow(new RuntimeException('no queue'))->getMock()->makePartial());
    }],
    'phones table missing' => [fn () => Schema::drop('push_subscriptions')],
]);

test('opening a phone message marks it read and goes where the bell goes', function () {
    $user = pushMember();
    $note = pushNote($user, ['url' => '/settings']);

    $this->actingAs($user)->get(route('notifications.open', $note->id))->assertRedirect('/settings');
    expect($note->fresh()->read_at)->not->toBeNull();

    $bad = pushNote($user, ['url' => 'https://evil.test/x']);
    $this->actingAs($user)->get(route('notifications.open', $bad->id))->assertRedirect(route('dashboard'));
});

test('another person\'s message cannot be opened', function () {
    $note = pushNote(pushMember());

    $this->actingAs(pushMember())->get(route('notifications.open', $note->id))->assertNotFound();
    expect($note->fresh()->read_at)->toBeNull();
});

test('signed out, the message opens after login', function () {
    $user = pushMember(['recovery_email_skipped_at' => now()]);
    $note = pushNote($user, ['url' => '/settings']);
    $open = route('notifications.open', $note->id);

    $this->get($open)->assertRedirect(route('login'));
    expect($note->fresh()->read_at)->toBeNull();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($open);
    $this->get($open)->assertRedirect('/settings');
});
