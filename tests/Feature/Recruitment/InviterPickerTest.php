<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\Referral;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Process\Process;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->seed(RoleSeeder::class);
    Notification::fake();
    $this->branch = Branch::factory()->create(['name' => 'Dasma']);
    $this->ross = User::factory()->member($this->branch)->create(['name' => 'Ross Reyes', 'email' => 'ross@example.com', 'phone' => '09170000000']);
});

function pickerJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => 'juan@example.com', 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('finds members by name and shows only a short name and branch', function () {
    $json = $this->getJson(route('join.inviters', ['q' => 'ros']))->assertOk()->json();

    expect($json['results'])->toBe([['id' => $this->ross->id, 'label' => 'Ross R. · Dasma']])
        ->and(json_encode($json))->not->toContain('ross@example.com')->not->toContain('09170000000');
});

it('needs at least 2 letters and never lists super-admins', function () {
    User::factory()->superAdmin()->create(['name' => 'Rosa Boss']);

    expect($this->getJson(route('join.inviters', ['q' => 'r']))->json('results'))->toBe([])
        ->and(collect($this->getJson(route('join.inviters', ['q' => 'ros']))->json('results'))->pluck('label')->all())->toBe(['Ross R. · Dasma']);
});

it('credits the picked member', function () {
    $this->post('/join', pickerJoin(['inviter_id' => $this->ross->id]))->assertRedirect(route('join.thanks'));

    expect(JoinApplication::sole()->referred_by_user_id)->toBe($this->ross->id);
});

it('stays optional and ignores someone who cannot be picked', function () {
    $boss = User::factory()->superAdmin()->create();

    $this->post('/join', pickerJoin(['inviter_id' => $boss->id]))->assertSessionHasNoErrors()->assertRedirect(route('join.thanks'));

    expect(JoinApplication::sole()->referred_by_user_id)->toBeNull();
});

it('lets an invite link win over the picker', function () {
    $other = User::factory()->member($this->branch)->create();

    $this->post('/join', pickerJoin(['ref' => Referral::codeFor($other), 'inviter_id' => $this->ross->id]));

    expect(JoinApplication::sole()->referred_by_user_id)->toBe($other->id);
});

it('shows the picker on the last step of the join form', function () {
    $this->get(route('join.create'))->assertOk()->assertSee('Who invited you?')->assertSee('data-join-inviter', false);
});

it('remembers an invite link on the device for 30 days', function () {
    $node = new Process(['node', '--test', base_path('tests/js/invite-memory.test.mjs')]);
    $node->run();
    if ($node->getExitCode() === 127 || str_contains($node->getErrorOutput(), 'not recognized')) {
        $this->markTestSkipped('Node is not installed.');
    }

    expect($node->isSuccessful())->toBeTrue($node->getOutput().$node->getErrorOutput());
});
