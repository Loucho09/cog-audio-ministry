<?php

use App\Http\Middleware\TrustHostsExceptHealthCheck;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;

require_once __DIR__.'/../../Support/duty-alarm.php';

const PRINT_ONE = 'AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99:AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99';
const PRINT_TWO = '01:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99:AA:BB:CC:DD:EE:FF:00:11:22:33:44:55:66:77:88:99';

function bearer(string $key): array
{
    return ['Authorization' => 'Bearer '.$key];
}

test('the app pairs, reads its duties and disconnects, without cookies, session or CSRF', function () {
    $user = alarmMember();
    $duty = alarmDuty($user);
    $code = alarm()->startPairing($user, challengeFor(), 'a');
    csrfOn();

    // Plain requests, as the app sends them: no "Accept: application/json".
    $paired = $this->post('/app/pair', ['code' => $code, 'verifier' => verifierOf()])->assertOk()->assertJsonStructure(['key']);
    $key = $paired->json('key');
    $duties = $this->get('/app/duties', bearer($key))->assertOk()->assertJsonPath('language', 'en')->assertJsonPath('duties.0.id', $duty->id);
    expect(array_keys($duties->json()))->toBe(['language', 'duties', 'latest_version', 'latest_ios_version'])
        ->and(array_keys($duties->json('duties.0')))->toBe(['id', 'starts_at', 'arrive_at', 'service', 'duty', 'place']);
    $gone = $this->delete('/app/phone', [], bearer($key))->assertOk()->assertExactJson(['connected' => false]);

    foreach ([$paired, $duties, $gone] as $response) {
        expect($response->headers->getCookies())->toBe([])
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    }
    $this->get('/app/duties', bearer($key))->assertUnauthorized();
});

test('a missing, unknown or removed key always gets the same 401', function () {
    $user = alarmMember();
    $removed = connectPhone($user);
    alarm()->turnOffAll($user);
    $same = ['message' => 'This phone is not connected.'];
    config(['app.debug' => false]);

    foreach ([[], bearer(''), bearer('nope'), bearer($removed), ['Authorization' => 'Basic '.$removed]] as $headers) {
        $this->get('/app/duties', $headers)->assertUnauthorized()->assertExactJson($same)->assertHeader('WWW-Authenticate', 'Bearer')->assertHeader('X-Frame-Options');
        $this->delete('/app/phone', [], $headers)->assertUnauthorized()->assertExactJson($same);
    }
    expect($this->get('/app/duties')->headers->get('Cache-Control'))->toContain('no-store');
});

test('being signed in on the site is not a key, and a waiting code is not one either', function () {
    $user = alarmMember();
    $code = alarm()->startPairing($user, challengeFor(), 'a');

    $this->actingAs($user)->get('/app/duties')->assertUnauthorized();
    $this->get('/app/duties', bearer($code))->assertUnauthorized();
    $this->get('/app/duties?key='.connectPhone($user))->assertUnauthorized();
});

test('a real "remember me" cookie of the browser signs nobody in on the app routes', function () {
    $user = alarmMember();
    $login = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => 'on']);
    $name = auth()->guard('web')->getRecallerName();
    $cookie = $login->getCookie($name, decrypt: false);
    expect($cookie)->not->toBeNull();
    auth()->forgetGuards();
    session()->flush();

    $response = $this->withCredentials()->withUnencryptedCookie($name, $cookie->getValue())->get('/app/duties')->assertUnauthorized();

    expect($response->headers->getCookies())->toBe([])->and(auth()->guard('web')->check())->toBeFalse();
});

test('a refused code is a plain 422 in JSON, never a redirect', function (array $body) {
    $words = __('alarm.refused');
    $response = $this->post('/app/pair', $body)->assertUnprocessable()->assertExactJson(['message' => $words, 'errors' => ['code' => [$words]]]);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->and($response->headers->getCookies())->toBe([]);
})->with([
    'empty' => [[]],
    'wrong' => [['code' => 'x', 'verifier' => 'y']],
    'lists' => [['code' => ['x'], 'verifier' => ['y']]],
]);

test('a wrong address or method under /app is JSON too', function () {
    $this->get('/app/nothing')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    $this->get('/app/pair')->assertMethodNotAllowed()->assertHeader('Content-Type', 'application/json');
});

test('limits: one phone cannot use up the limit of the others on the same church IP', function () {
    $one = connectPhone(alarmMember(), 'a');
    $two = connectPhone(alarmMember(), 'b');
    foreach (range(1, 20) as $ignored) {
        $this->get('/app/duties', bearer($one))->assertOk();
    }

    $this->get('/app/duties', bearer($one))->assertTooManyRequests()->assertHeader('Retry-After')->assertHeader('Content-Type', 'application/json');
    $this->get('/app/duties', bearer($two))->assertOk();
});

test('limits: one IP cannot flood with made-up keys or codes', function () {
    foreach (range(1, 600) as $n) {
        $this->get('/app/duties', bearer('key-'.$n));
    }
    $this->get('/app/duties', bearer('one-more'))->assertTooManyRequests();

    foreach (range(1, 60) as $n) {
        $this->post('/app/pair', ['code' => 'code-'.$n, 'verifier' => 'x'])->assertUnprocessable();
    }
    $this->post('/app/pair', ['code' => 'one-more', 'verifier' => 'x'])->assertTooManyRequests();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/app/pair', ['code' => 'x', 'verifier' => 'x'])->assertUnprocessable();
});

test('only the real host is served', function () {
    app()->bind(TrustHostsExceptHealthCheck::class, fn (Application $app) => new class($app) extends TrustHostsExceptHealthCheck
    {
        protected function shouldSpecifyTrustedHosts()
        {
            return true;
        }
    });

    $key = connectPhone(alarmMember());
    $this->get('/app/duties', bearer($key))->assertOk();
    expect($this->get('http://evil.example/app/duties', bearer($key))->getStatusCode())->toBeIn([400, 404]);
    Request::setTrustedHosts([]);
});

test('assetlinks.json is there only with a good fingerprint', function (?string $set, ?array $fingerprints) {
    config(['ministry.android.cert_sha256' => $set]);
    $response = $this->get('/.well-known/assetlinks.json');

    if ($fingerprints === null) {
        $response->assertNotFound();

        return;
    }

    $response->assertOk()->assertHeader('Content-Type', 'application/json')->assertExactJson([[
        'relation' => ['delegate_permission/common.handle_all_urls'],
        'target' => ['namespace' => 'android_app', 'package_name' => 'online.cogaudioministry.app', 'sha256_cert_fingerprints' => $fingerprints],
    ]]);
    expect($response->headers->getCookies())->toBe([]);
})->with([
    'not set' => [null, null],
    'empty' => ['', null],
    'bad' => ['AA:BB', null],
    'without colons' => [str_repeat('A', 64), null],
    'one' => [PRINT_ONE, [PRINT_ONE]],
    'two, small letters and a space' => [strtolower(PRINT_ONE).', '.PRINT_TWO, [PRINT_ONE, PRINT_TWO]],
    'one good, one bad' => ['nope,'.PRINT_TWO, [PRINT_TWO]],
]);

test('the app hears the newest version only when there is a good file to download', function (?string $url, mixed $version, int $told) {
    config(['ministry.android.download_url' => $url, 'ministry.android.version' => $version]);

    $answer = $this->get('/app/duties', bearer(connectPhone(alarmMember())))->assertOk();
    expect($answer->json('latest_version'))->toBe($told);
})->with([
    'nothing set' => [null, 0, 0],
    'both set' => ['https://files.example.org/app-4.apk', '4', 4],
    'no file yet' => ['', '4', 0],
    'not https' => ['http://files.example.org/app-4.apk', '4', 0],
    'no version' => ['https://files.example.org/app-4.apk', '', 0],
    'version name by mistake' => ['https://files.example.org/app-4.apk', '0.4', 0],
    'below zero' => ['https://files.example.org/app-4.apk', '-1', 0],
    'too high for Android' => ['https://files.example.org/app-4.apk', '99999999999', 0],
]);

test('the iPhone app hears its newest version only when there is a good manifest to install', function (?string $url, mixed $version, int $told) {
    config(['ministry.iphone.manifest_url' => $url, 'ministry.iphone.version' => $version]);

    $answer = $this->get('/app/duties', bearer(connectPhone(alarmMember())))->assertOk();
    expect($answer->json('latest_ios_version'))->toBe($told);
})->with([
    'nothing set' => [null, 0, 0],
    'both set' => ['https://files.example.org/cog-audio.plist', '4', 4],
    'not https' => ['http://files.example.org/cog-audio.plist', '4', 0],
    'not a manifest' => ['https://files.example.org/cog-audio.ipa', '4', 0],
    'no version' => ['https://files.example.org/cog-audio.plist', '', 0],
]);

test('a key belongs to one person only', function () {
    $ana = alarmMember(['name' => 'Ana Reyes']);
    $ben = alarmMember(['name' => 'Ben Cruz']);
    alarmDuty($ana);
    $his = alarmDuty($ben);

    $answer = $this->actingAs($ana)->get('/app/duties', bearer(connectPhone($ben)))->assertOk()->assertJsonCount(1, 'duties')->assertJsonPath('duties.0.id', $his->id);
    expect($answer->getContent())->not->toContain('Ana')->not->toContain('Ben');
});
