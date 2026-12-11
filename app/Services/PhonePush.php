<?php

namespace App\Services;

use App\Models\User;
use App\Support\NoticeText;
use App\Support\NoticeTime;
use App\Support\PhoneMessage;
use App\Support\PushAddress;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Minishlink\WebPush\ContentEncoding;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Throwable;

/**
 * Phone messages (brain/Features/phone-push.md): which phones a person turned on, and sending them the same words as the bell.
 * Sending never throws: the bell and the email must not depend on it.
 */
class PhonePush
{
    use Localizable;

    public const MAX_PHONES = 5;

    /** How long a push service keeps a message for a phone that is off. */
    private const KEEP_SECONDS = 86400;

    private const REMINDERS = ['duty_reminder_soon', 'duty_reminder_day'];

    public function __construct(private readonly Container $container, private readonly AccountSettings $settings) {}

    /** Are the push keys set (and the right size)? If not, nothing is shown and nothing is sent. */
    public function ready(): bool
    {
        return strlen((string) self::decode(config('webpush.vapid.public_key'))) === 65
            && strlen((string) self::decode(config('webpush.vapid.private_key'))) === 32;
    }

    /**
     * Save this phone. A phone saved for someone else moves to this user; over MAX_PHONES the one turned on longest ago goes.
     *
     * @param  array<string, mixed>  $subscription  {endpoint, keys: {p256dh, auth}, encoding} from the browser
     *
     * @throws ValidationException when it is not a real subscription at a known push service
     */
    public function turnOn(User $user, array $subscription): void
    {
        if (! $this->ready()) {
            throw ValidationException::withMessages(['endpoint' => __('phone_push.failed')]);
        }

        $phone = Validator::make($subscription, [
            'endpoint' => ['required', $this->rule(PushAddress::allowed(...))],
            // A point on the P-256 curve (65 bytes, starts with 4) and a 16-byte secret.
            'keys.p256dh' => ['required', $this->rule(fn ($key) => strlen((string) self::decode($key)) === 65 && self::decode($key)[0] === "\x04")],
            'keys.auth' => ['required', $this->rule(fn ($key) => strlen((string) self::decode($key)) === 16)],
            'encoding' => ['required', Rule::enum(ContentEncoding::class)],
        ])->validate();

        // The lock makes two taps (or two people on one phone) wait for each other; the unique index and the single upsert decide the owner.
        DB::transaction(function () use ($user, $phone) {
            if (! User::query()->whereKey($user->getKey())->lockForUpdate()->exists()) {
                return;
            }

            PushSubscription::query()->upsert([[
                'subscribable_type' => $user->getMorphClass(),
                'subscribable_id' => $user->getKey(),
                'endpoint' => $phone['endpoint'],
                'public_key' => $phone['keys']['p256dh'],
                'auth_token' => $phone['keys']['auth'],
                'content_encoding' => $phone['encoding'],
            ]], ['endpoint'], ['subscribable_type', 'subscribable_id', 'public_key', 'auth_token', 'content_encoding', 'updated_at']);

            $others = fn () => $this->phones($user)->where('endpoint', '!=', $phone['endpoint']);
            $keep = $others()->latest('updated_at')->latest('id')->limit(self::MAX_PHONES - 1)->pluck('id');
            $others()->whereNotIn('id', $keep)->delete();
        }, 3);
    }

    /** Forget this phone. Unknown or another person's phone: nothing happens. */
    public function turnOff(User $user, string $endpoint): void
    {
        $this->phones($user)->where('endpoint', $endpoint)->delete();
    }

    /** Forget every phone of this person. */
    public function turnOffAll(User $user): void
    {
        $this->phones($user)->delete();
    }

    /**
     * Send one bell message to its owner's phones, in their language. Nothing is sent when it was already read, when the owner is gone,
     * or when it is a reminder for a duty that has started.
     *
     * @return int how many phones accepted it
     */
    public function send(DatabaseNotification $notice): int
    {
        $user = $notice->notifiable;
        $keep = $this->secondsToKeep($notice);

        if (! $this->ready() || $notice->read_at !== null || ! $user instanceof User || $keep < 1 || NoticeText::title($notice) === '') {
            return 0;
        }

        return $this->deliver($this->phones($user)->get()->all(), $this->inLanguageOf($user, fn () => $this->message(
            title: NoticeText::title($notice),
            body: NoticeText::text($notice),
            url: route('notifications.open', $notice->getKey(), absolute: false),
            tag: (string) $notice->getKey(),
        )->options(['TTL' => $keep, 'urgency' => $this->isReminder($notice) ? 'high' : 'normal'])));
    }

    /** Send a test message to this phone only. False when it is not this person's phone or the message was not accepted. */
    public function test(User $user, string $endpoint): bool
    {
        $phone = $this->ready() ? $this->phones($user)->where('endpoint', $endpoint)->first() : null;

        return $phone !== null && $this->deliver([$phone], $this->inLanguageOf($user, fn () => $this->message(
            title: __('phone_push.test.title'),
            body: __('phone_push.test.body'),
            url: route('settings.edit', absolute: false),
            tag: 'test-'.now()->getTimestamp(), // a new tag each time, so a second test also makes a sound
        )->options(['TTL' => 60, 'urgency' => 'high']))) === 1;
    }

    /** @param  array<PushSubscription>  $phones */
    private function deliver(array $phones, WebPushMessage $message): int
    {
        $accepted = 0;

        // One by one: a phone with a broken key must not stop the others.
        foreach ($phones as $phone) {
            try {
                if (! PushAddress::allowed($phone->endpoint)) {
                    $phone->delete();

                    continue;
                }

                $channel ??= $this->container->make(WebPushChannel::class);
                $push = new PhoneMessage($phone, $message);

                // The channel removes phones the push service says are gone (404 or 410).
                foreach ($channel->send($push, $push) as $report) {
                    $status = $report->getResponse()?->getStatusCode();

                    if ($report->isSuccess() && $status >= 200 && $status < 300) {
                        $accepted++;
                    } elseif (! $report->isSubscriptionExpired()) {
                        // Never the whole address: it is enough to send to that phone.
                        Log::warning('Phone message not accepted', [
                            'host' => parse_url($phone->endpoint, PHP_URL_HOST),
                            'status' => $status,
                            'reason' => $status === null ? Str::before($report->getReason(), ' (see ') : null,
                        ]);
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $accepted;
    }

    private function message(string $title, string $body, string $url, string $tag): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(Str::limit($title, 150))
            ->body(Str::limit($body, 150))
            ->icon('/images/app-icon-192.png')
            ->lang(app()->getLocale())
            // Same tag = the same message: a phone never lists it twice.
            ->tag($tag)
            ->data(['url' => $url]);
    }

    /** A reminder only makes sense until the duty starts; anything else waits a day at most. */
    private function secondsToKeep(DatabaseNotification $notice): int
    {
        $start = $this->isReminder($notice) ? NoticeTime::dutyStart($notice->data) : null;

        return $start === null ? self::KEEP_SECONDS : min(self::KEEP_SECONDS, $start->getTimestamp() - now()->getTimestamp());
    }

    private function isReminder(DatabaseNotification $notice): bool
    {
        return in_array($notice->data['type'] ?? null, self::REMINDERS, true);
    }

    private function inLanguageOf(User $user, Closure $words): WebPushMessage
    {
        return $this->withLocale($this->settings->for($user)['locale'], $words);
    }

    /** @return Builder<PushSubscription> */
    private function phones(User $user): Builder
    {
        return PushSubscription::query()
            ->where('subscribable_type', $user->getMorphClass())
            ->where('subscribable_id', $user->getKey());
    }

    private function rule(Closure $passes): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($passes) {
            if (! $passes($value)) {
                $fail(__('phone_push.failed'));
            }
        };
    }

    /** Base64url to bytes, or null when it is anything else. */
    private static function decode(mixed $text): ?string
    {
        if (! is_string($text) || strlen($text) > 200 || ! preg_match('/\A[A-Za-z0-9_-]+={0,2}\z/', $text)) {
            return null;
        }

        return base64_decode(strtr(rtrim($text, '='), '-_', '+/'), true) ?: null;
    }
}
