<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\Referral;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->seed(RoleSeeder::class);
    Notification::fake();
});

function inviteJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => 'juan@example.com', 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('credits the member whose invite link was used', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->post('/join', inviteJoin(['ref' => Referral::codeFor($member)]))->assertRedirect(route('join.thanks'));

    expect(JoinApplication::sole()->referred_by_user_id)->toBe($member->id);
});

it('ignores a tampered or unknown invite code', function (string $code) {
    $this->post('/join', inviteJoin(['ref' => $code]))->assertSessionHasNoErrors()->assertRedirect(route('join.thanks'));

    expect(JoinApplication::sole()->referred_by_user_id)->toBeNull();
})->with(['1-00000000', 'abc', '99999-deadbeef']);

it('cannot set the inviter by mass assignment', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->post('/join', inviteJoin(['referred_by_user_id' => $member->id]));

    expect(JoinApplication::sole()->referred_by_user_id)->toBeNull();
});

it('keeps the invite code on the join page and shows the invite card to members', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $code = Referral::codeFor($member);

    $this->get(route('join.create', ['ref' => $code]))->assertOk()->assertSee('name="ref" value="'.$code.'"', false);

    $this->actingAs($member)->get(route('member.page', 'invite'))->assertOk()
        ->assertSee('Invite a friend')
        ->assertSee(Referral::linkFor($member), false);
});
