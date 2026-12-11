<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\PhonePush;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Minishlink\WebPush\WebPush;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\Support\PlainWebPush;

/* Helpers for tests/Feature/PhonePush. The keys are made from repeated letters: the right size, never real. */

function b64url(string $bytes): string
{
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

/** Push keys on, encryption off, every push service answers $status. */
function pushReady(int $status = 201): void
{
    config(['webpush.vapid.public_key' => b64url("\x04".str_repeat('a', 64)), 'webpush.vapid.private_key' => b64url(str_repeat('b', 32))]);
    app()->when(WebPushChannel::class)->needs(WebPush::class)->give(fn () => PlainWebPush::make());
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response('', $status)]);
}

function pushMember(array $with = []): User
{
    return User::factory()->member(Branch::factory()->create())->create($with);
}

/** @return array<string, mixed> what the browser sends for a phone named $name */
function phone(string $name = 'one', ?string $endpoint = null): array
{
    return [
        'endpoint' => $endpoint ?? 'https://fcm.googleapis.com/fcm/send/'.$name,
        'keys' => ['p256dh' => b64url("\x04".str_repeat('k', 64)), 'auth' => b64url(str_repeat('s', 16))],
        'encoding' => 'aes128gcm',
    ];
}

function push(): PhonePush
{
    return app(PhonePush::class);
}

function pushNote(User $user, array $data = [], array $with = []): DatabaseNotification
{
    return $user->notifications()->create(array_merge([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\DutyAssigned',
        'data' => array_merge(['type' => 'duty_assigned', 'message' => 'You are on audio.', 'url' => '/dashboard'], $data),
    ], $with));
}

/** @return Collection<int, Request> */
function pushed(): Collection
{
    return Http::recorded()->map(fn (array $pair) => $pair[0]);
}

/** @return list<string> the phones saved for this user, by name */
function phonesOf(User $user): array
{
    return PushSubscription::query()->where('subscribable_id', $user->id)->orderBy('id')->pluck('endpoint')
        ->map(fn (string $endpoint) => Str::afterLast($endpoint, '/'))->all();
}
