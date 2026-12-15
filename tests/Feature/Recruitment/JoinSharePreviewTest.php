<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\Referral;

it('gives /join a share preview with its own picture', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:title" content="Join the COG Audio Ministry">')
        ->toContain('og:description" content="No experience needed.')
        ->toContain('<meta property="og:url" content="'.route('join.create').'">')
        ->toContain('<meta property="og:image" content="'.asset('images/og-join.jpg').'">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta name="twitter:image" content="'.asset('images/og-join.jpg').'">');
});

it('keeps a valid invite code in the shared link and names no member', function () {
    $member = User::factory()->member(Branch::factory()->create())->create(['name' => 'Ross Rivera']);
    $link = Referral::linkFor($member);

    $html = $this->get($link)->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:url" content="'.e($link).'">');
    preg_match_all('/<meta (?:property="og:|name="twitter:)[^>]+>/', $html, $tags);
    expect(implode("\n", $tags[0]))->not->toContain('Ross');
});

it('drops a made-up invite code from the shared link', function () {
    $html = $this->get(route('join.create', ['ref' => '999-deadbeef']))->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:url" content="'.route('join.create').'">');
});

it('leaves the other pages on the site preview', function () {
    $this->get(route('serve'))->assertOk()->assertSee(asset('images/cover-1200.webp'), false)->assertDontSee('og-join.jpg', false);
});

it('ships a 1200 by 630 preview picture', function () {
    [$width, $height] = getimagesize(public_path('images/og-join.jpg'));

    expect([$width, $height])->toBe([1200, 630]);
});
