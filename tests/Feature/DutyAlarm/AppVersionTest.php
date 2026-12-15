<?php

test('the app version needs no key and tells the newest app', function () {
    config(['ministry.android.download_url' => 'https://example.org/cog-audio-5.apk', 'ministry.android.version' => 5, 'ministry.android.version_name' => '0.5']);

    $answer = $this->get('/app/version')->assertOk()
        ->assertExactJson(['version' => 5, 'name' => '0.5', 'download_url' => 'https://example.org/cog-audio-5.apk']);

    expect($answer->headers->getCookies())->toBe([])
        ->and($answer->headers->get('Cache-Control'))->toContain('no-store');
});

test('without a good download address no app is asked to update', function (?string $url, mixed $version) {
    config(['ministry.android.download_url' => $url, 'ministry.android.version' => $version, 'ministry.android.version_name' => '0.5']);

    $this->get('/app/version')->assertOk()->assertJsonPath('version', 0)->assertJsonPath('download_url', null);
})->with([
    'no address' => [null, 5],
    'not https' => ['http://example.org/app.apk', 5],
    'no version' => ['https://example.org/app.apk', null],
    'bad version' => ['https://example.org/app.apk', 'five'],
]);
