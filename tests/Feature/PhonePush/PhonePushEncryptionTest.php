<?php

use Illuminate\Support\Facades\Http;
use Minishlink\WebPush\VAPID;

require_once __DIR__.'/../../Support/phone-push.php';

/* The real encryption and the real client settings. PHP must be able to make EC keys; on Windows that needs OPENSSL_CONF. */
beforeEach(function () {
    $canMakeKeys = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]) !== false;

    if (! $canMakeKeys) {
        $this->markTestSkipped('PHP cannot make EC keys here. Set OPENSSL_CONF to the openssl.cnf of your PHP folder and run again.');
    }

    $server = VAPID::createVapidKeys();
    $this->phone = VAPID::createVapidKeys();
    config(['webpush.vapid.public_key' => $server['publicKey'], 'webpush.vapid.private_key' => $server['privateKey'], 'webpush.vapid.subject' => null, 'app.url' => 'https://audio.example.org']);
});

test('messages leave encrypted and signed, with a short timeout and no redirects', function () {
    $options = null;
    Http::preventStrayRequests();
    Http::fake(function ($request, array $with) use (&$options) {
        $options = $with;

        return Http::response('', 201);
    });
    $user = pushMember();
    push()->turnOn($user, array_replace_recursive(phone(), ['keys' => ['p256dh' => $this->phone['publicKey']]]));

    expect(push()->send(pushNote($user, ['message' => 'Secret words'])))->toBe(1);

    $request = pushed()[0];
    $claims = json_decode(base64_decode(strtr(explode('.', substr($request->header('Authorization')[0], 8))[1], '-_', '+/')), true);
    expect($request->body())->not->toContain('Secret words')
        ->and($request->header('Content-Encoding'))->toBe(['aes128gcm'])
        ->and($claims['aud'])->toBe('https://fcm.googleapis.com')
        ->and($claims['sub'])->toBe('https://audio.example.org')
        ->and($options['timeout'])->toBe(10)
        ->and($options['connect_timeout'])->toBe(5)
        ->and($options['allow_redirects'])->toBeFalse();
});
