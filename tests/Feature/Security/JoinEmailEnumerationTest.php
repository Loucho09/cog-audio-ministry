<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\NewJoinApplication;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

// Security audit 2026-12-06, lead 5: the join form answers the same for known and unknown emails.
beforeEach(function () {
    Mail::fake();
    Notification::fake();
    config(['ministry.email' => null]);
    $this->branch = Branch::factory()->create();
    User::factory()->superAdmin()->create();
    User::factory()->create(['email' => 'member@example.test']);
    JoinApplication::factory()->pending()->create(['email' => 'pending@example.test', 'branch_id' => $this->branch->id]);
});

function enumPayload(Branch $branch, string $email, array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Test Person',
        'contact_number' => '09171234567',
        'facebook_url' => 'https://www.facebook.com/juan.test',
        'email' => $email,
        'branch_id' => $branch->id,
        'roles' => ['sound'],
        'experience' => 'some',
        'special_events' => '1',
        'consent' => '1',
        'website' => '',
    ], $overrides);
}

it('gives identical errors for a member, a pending and an unknown email when another field fails', function () {
    $errors = collect(['member@example.test', 'pending@example.test', 'unknown@example.test'])
        ->map(fn ($email) => $this->postJson(route('join.store'), enumPayload($this->branch, $email, ['consent' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['consent'])
            ->assertJsonMissingValidationErrors(['email'])
            ->json('errors'));

    expect($errors[0])->toBe($errors[2])->and($errors[1])->toBe($errors[2]);
    expect(JoinApplication::count())->toBe(1);
    Notification::assertNothingSent();
});

it('answers a valid submit with a taken email exactly like a new one, but saves and sends nothing', function () {
    $new = $this->postJson(route('join.store'), enumPayload($this->branch, 'unknown@example.test'))->assertCreated();
    Notification::assertSentTimes(NewJoinApplication::class, 1);

    $member = $this->postJson(route('join.store'), enumPayload($this->branch, 'member@example.test'))->assertCreated();
    $pending = $this->postJson(route('join.store'), enumPayload($this->branch, 'pending@example.test'))->assertCreated();

    expect($member->json())->toBe($new->json())->and($pending->json())->toBe($new->json());
    expect(JoinApplication::where('email', 'member@example.test')->exists())->toBeFalse()
        ->and(JoinApplication::where('email', 'pending@example.test')->count())->toBe(1);
    Notification::assertSentTimes(NewJoinApplication::class, 1);
    Mail::assertNothingQueued();
    Mail::assertNothingSent();
});

it('redirects a taken email to the same thank-you page', function () {
    $this->post(route('join.store'), enumPayload($this->branch, 'member@example.test'))
        ->assertRedirect(route('join.thanks'))
        ->assertSessionHasNoErrors();

    expect(JoinApplication::count())->toBe(1);
    Notification::assertNothingSent();
});
