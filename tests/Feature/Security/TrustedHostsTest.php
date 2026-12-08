<?php

use App\Http\Middleware\TrustHostsExceptHealthCheck;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;

// Security hardening batch 2 (audit run-1, 2026-12-06): only the APP_URL host is trusted.
// Laravel skips trusted hosts while running tests, so these tests swap in a copy that always applies them.
// bootstrap/app.php replaces TrustHosts with TrustHostsExceptHealthCheck, so the copy must extend and bind that class.
beforeEach(function () {
    app()->bind(TrustHostsExceptHealthCheck::class, fn (Application $app) => new class($app) extends TrustHostsExceptHealthCheck
    {
        protected function shouldSpecifyTrustedHosts()
        {
            return true;
        }
    });
});

afterEach(function () {
    Request::setTrustedHosts([]);
});

it('serves the normal APP_URL host', function () {
    $this->get('/')->assertOk();
});

it('rejects a request for a foreign host', function () {
    $status = $this->get('http://evil.example/')->getStatusCode();

    expect($status)->toBeIn([400, 404]);
});

it('rejects a host that only starts with the APP_URL host', function () {
    $host = parse_url(config('app.url'), PHP_URL_HOST);

    expect($this->get("http://{$host}.evil.example/")->getStatusCode())->toBeIn([400, 404]);
});

it('accepts the www twin of the APP_URL host', function () {
    $host = preg_replace('/^www\./i', '', parse_url(config('app.url'), PHP_URL_HOST));

    $this->get("http://www.{$host}/")->assertOk();
});

it('rejects other subdomains of the APP_URL host', function () {
    $host = preg_replace('/^www\./i', '', parse_url(config('app.url'), PHP_URL_HOST));

    expect($this->get("http://evil.{$host}/")->getStatusCode())->toBeIn([400, 404]);
});
