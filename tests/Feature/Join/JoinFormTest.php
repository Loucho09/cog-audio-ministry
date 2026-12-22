<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

const GENERIC_DUPLICATE = "We can't take a new request with this email. If you already asked to join or have an account, please wait for our reply or try logging in.";

function joinPayload(array $overrides = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz',
        'roles' => ['sound'],
        'special_events' => '1',
        'experience' => 'some',
        'available_services' => [],
        'message' => 'Happy to help.',
        'contact_number' => '09171234567',
        'email' => 'juan@example.com',
        'facebook_url' => 'https://facebook.com/juan',
        'branch_id' => Branch::factory()->create()->id,
        'consent' => '1',
        'website' => '',
    ], $overrides);
}

beforeEach(fn () => RateLimiter::clear(md5('join-form'.'join:127.0.0.1')));

it('renders the form and thank-you pages', function () {
    Branch::factory()->create(['name' => 'Branch Alpha']);

    $this->get(route('join.create'))->assertOk()->assertSee('Branch Alpha')->assertSee('<title>Join the Team', false)
        ->assertSee('If you are approved, you will receive an email to set up your account.')
        ->assertDontSee('will get back to you');
    $this->get(route('join.thanks'))->assertOk()
        ->assertSee('Thank you for applying')
        ->assertSee('If you are approved, you will receive an email');
});

it('saves a pending application with server-side consent', function () {
    $this->post(route('join.store'), joinPayload(['status' => 'approved', 'user_id' => 1, 'reviewed_by' => 1, 'consented_at' => '2000-01-01']))
        ->assertRedirect(route('join.thanks'));

    $app = JoinApplication::firstOrFail();
    expect($app->status)->toBe(JoinApplication::STATUS_PENDING)
        ->and($app->user_id)->toBeNull()
        ->and($app->reviewed_by)->toBeNull()
        ->and($app->consented_at->isToday())->toBeTrue();
});

it('rejects invalid input', function (array $override, string $field) {
    $this->post(route('join.store'), joinPayload($override))->assertSessionHasErrors($field);
    expect(JoinApplication::count())->toBe(0);
})->with([
    'no name' => [['full_name' => ''], 'full_name'],
    'bad age' => [['age' => 'abc'], 'age'],
    'bad email' => [['email' => 'nope'], 'email'],
    'non-https facebook' => [['facebook_url' => 'javascript:alert(1)'], 'facebook_url'],
    'unknown branch' => [['branch_id' => 99999], 'branch_id'],
    'age zero' => [['age' => 0], 'age'],
    'no roles' => [['roles' => []], 'roles'],
    'bad role' => [['roles' => ['dj']], 'roles.0'],
    'duplicate role' => [['roles' => ['sound', 'sound']], 'roles.0'],
    'one word name' => [['full_name' => 'Juan'], 'full_name'],
    'long name' => [['full_name' => 'Juan '.str_repeat('a', 80)], 'full_name'],
    'no availability' => [['special_events' => '0', 'available_services' => []], 'availability'],
    'no experience' => [['experience' => ''], 'experience'],
    'bad experience' => [['experience' => 'guru'], 'experience'],
    'unknown service' => [['available_services' => [999999]], 'available_services.0'],
    'long message' => [['message' => str_repeat('a', 501)], 'message'],
    'no email' => [['email' => ''], 'email'],
    'no consent' => [['consent' => null], 'consent'],
    'landline number' => [['contact_number' => '(02) 8123 4567'], 'contact_number'],
    'too short number' => [['contact_number' => '0917 123'], 'contact_number'],
    'foreign number' => [['contact_number' => '+1 415 555 0100'], 'contact_number'],
    'letters in number' => [['contact_number' => '0917 abc 4567'], 'contact_number'],
    'not starting with 9' => [['contact_number' => '08171234567'], 'contact_number'],
    'too long number' => [['contact_number' => '091712345678'], 'contact_number'],
    'no number' => [['contact_number' => ''], 'contact_number'],
]);

it('accepts PH mobile numbers in the usual formats and stores +639...', function (string $number) {
    $this->post(route('join.store'), joinPayload(['contact_number' => $number]))->assertRedirect(route('join.thanks'));
    expect(JoinApplication::firstOrFail()->contact_number)->toBe('+639171234567');
})->with([
    'bare' => '9171234567',
    'spaced bare' => '917 123 4567',
    'plain' => '09171234567',
    'spaced' => '0917 123 4567',
    'dashed' => '0917-123-4567',
    'country code' => '+639171234567',
    'country code spaced' => '+63 917 123 4567',
]);

it('explains the PH mobile format when the number is wrong', function () {
    $this->postJson(route('join.store'), joinPayload(['contact_number' => '12345']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.contact_number.0', 'Use a PH mobile number like 917 123 4567.');
});

it('uses the contract messages for name, email, availability', function () {
    $this->postJson(route('join.store'), joinPayload(['full_name' => 'Juan', 'email' => 'nope', 'special_events' => '0']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.full_name.0', 'Please add your first and last name.')
        ->assertJsonPath('errors.email.0', 'That email looks incomplete.')
        ->assertJsonPath('errors.availability.0', 'Please pick at least one time you are free.');
});

it('accepts a service pick alone as availability and several roles', function () {
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['is_active' => true, 'branch_id' => $branch->id]);

    $this->postJson(route('join.store'), joinPayload(['branch_id' => $branch->id, 'special_events' => '0', 'available_services' => [$service->id], 'roles' => ['livestream', 'sound']]))
        ->assertCreated();

    $app = JoinApplication::firstOrFail();
    expect($app->roles)->toBe(['livestream', 'sound'])
        ->and($app->role)->toBe('livestream')
        ->and($app->special_events)->toBeFalse()
        ->and($app->rolesLabel())->toBe('Livestream, Sound / FOH & monitors');
});

it('silently drops honeypot submissions', function () {
    $this->post(route('join.store'), joinPayload(['website' => 'http://spam.test']))
        ->assertRedirect(route('join.thanks'));

    expect(JoinApplication::count())->toBe(0);
});

it('honeypot short-circuits before validation and lookups', function () {
    User::factory()->create(['email' => 'juan@example.com']);

    $this->post(route('join.store'), joinPayload(['website' => 'spam', 'full_name' => '', 'age' => 'x', 'branch_id' => 999999]))
        ->assertRedirect(route('join.thanks'))
        ->assertSessionHasNoErrors();

    expect(JoinApplication::count())->toBe(0);
});

it('saves the step 2 and 3 fields and accepts a missing age', function () {
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['is_active' => true, 'branch_id' => $branch->id]);
    $payload = joinPayload(['branch_id' => $branch->id, 'available_services' => [$service->id], 'message' => 'Hello <b>team</b>']);

    $this->post(route('join.store'), $payload)->assertRedirect(route('join.thanks'));

    $app = JoinApplication::firstOrFail();
    expect($app->age)->toBeNull()
        ->and($app->role)->toBe('sound')
        ->and($app->roles)->toBe(['sound'])
        ->and($app->experience)->toBe('some')
        ->and($app->available_services)->toBe([$service->id])
        ->and($app->message)->toBe('Hello <b>team</b>')
        ->and($app->branch_id)->toBe($payload['branch_id']);
});

it('rejects an inactive service', function () {
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['is_active' => false, 'branch_id' => $branch->id]);

    $this->post(route('join.store'), joinPayload(['branch_id' => $branch->id, 'available_services' => [$service->id]]))
        ->assertSessionHasErrors('available_services.0');
});

it('rejects a service that belongs to another branch (422 for json)', function () {
    $chosen = Branch::factory()->create();
    $service = Service::factory()->create(['is_active' => true, 'branch_id' => Branch::factory()->create()->id]);
    $payload = joinPayload(['branch_id' => $chosen->id, 'available_services' => [$service->id]]);

    $this->postJson(route('join.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('available_services.0');

    expect(JoinApplication::count())->toBe(0);
});

it('returns 201 json for json submissions', function () {
    $this->postJson(route('join.store'), joinPayload())
        ->assertCreated()
        ->assertExactJson([
            'ok' => true,
            'message' => "Thank you! We'll message you within the week.",
            'first_name' => 'Juan',
            'contact_number' => '+63 917 123 4567',
        ]);

    $app = JoinApplication::firstOrFail();
    expect($app->contact_number)->toBe('+639171234567')
        ->and($app->roles)->toBe(['sound'])
        ->and($app->role)->toBe('sound')
        ->and($app->special_events)->toBeTrue();
});

it('returns 422 json errors for invalid json submissions', function () {
    $this->postJson(route('join.store'), joinPayload(['roles' => ['nope']]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('roles.0');
});

it('returns the same silent 201 for json honeypot hits', function () {
    $this->postJson(route('join.store'), joinPayload(['website' => 'spam']))
        ->assertCreated()
        // Same shape as a real success, so a bot cannot tell them apart.
        ->assertExactJson(['ok' => true, 'message' => "Thank you! We'll message you within the week.", 'first_name' => 'Juan', 'contact_number' => '+63 917 123 4567']);

    expect(JoinApplication::count())->toBe(0);
});

it('rate limits json submissions too', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson(route('join.store'), joinPayload(['website' => 'bot']))->assertCreated();
    }

    $this->postJson(route('join.store'), joinPayload())->assertStatus(429);
});

it('returns 422 json keyed by field for an empty payload', function () {
    $this->postJson(route('join.store'), [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['roles', 'full_name', 'contact_number', 'email', 'branch_id', 'availability', 'experience', 'consent']);
});

it('accepts a young age since there is no minimum', function () {
    $this->post(route('join.store'), joinPayload(['age' => 1]))->assertRedirect(route('join.thanks'));
});

// Security audit 2026-12-06: a taken email gets the normal thank-you (no account hint), but nothing is saved.
it('quietly skips an email that belongs to a user, with the normal thank-you', function () {
    User::factory()->create(['email' => 'juan@example.com']);

    $this->post(route('join.store'), joinPayload(['email' => '  JUAN@Example.com ']))
        ->assertRedirect(route('join.thanks'))
        ->assertSessionHasNoErrors();
    expect(JoinApplication::count())->toBe(0);
});

it('quietly skips an email with a pending application, with the normal thank-you', function () {
    JoinApplication::factory()->pending()->create(['email' => 'juan@example.com']);

    $this->post(route('join.store'), joinPayload(['email' => 'JUAN@example.com']))
        ->assertRedirect(route('join.thanks'))
        ->assertSessionHasNoErrors();
    expect(JoinApplication::count())->toBe(1);
});

it('lets a rejected applicant apply again', function () {
    JoinApplication::factory()->rejected()->create(['email' => 'juan@example.com']);

    $this->post(route('join.store'), joinPayload())->assertRedirect(route('join.thanks'));
    expect(JoinApplication::count())->toBe(2);
});

it('rate limits submissions with 429', function () {
    foreach (range(1, 5) as $_) {
        $this->post(route('join.store'), joinPayload(['website' => 'bot']))->assertRedirect();
    }

    $this->post(route('join.store'), joinPayload())->assertStatus(429);
});

it('renders field errors accessibly after a failed submit', function () {
    $this->followingRedirects()->from(route('join.create'))
        ->post(route('join.store'), joinPayload(['email' => 'not-an-email']))
        ->assertOk()
        ->assertSee('Please check the form')
        // The shared form reads the server errors from its Alpine config and opens on the step that owns the field.
        ->assertSee('\u0022serverErrors\u0022:{\u0022email\u0022:', false);
});

it('shows plain, friendly validation messages', function () {
    $this->postJson(route('join.store'), joinPayload(['email' => 'nope', 'age' => 'abc', 'facebook_url' => 'facebook', 'consent' => '']))
        ->assertJsonPath('errors.email.0', 'That email looks incomplete.')
        ->assertJsonPath('errors.age.0', 'Please type your age in numbers, like 24.')
        ->assertJsonPath('errors.facebook_url.0', 'Paste the link of your Facebook profile, like facebook.com/yourname.')
        ->assertJsonPath('errors.consent.0', 'Please tick the box so we can contact you about your request.');
});

it('answers a member, a pending request and a new email the same way, with no account hint', function () {
    User::factory()->create(['email' => 'a@example.com']);
    JoinApplication::factory()->pending()->create(['email' => 'b@example.com']);

    $member = $this->postJson(route('join.store'), joinPayload(['email' => 'a@example.com']))->assertCreated()->json();
    $pending = $this->postJson(route('join.store'), joinPayload(['email' => 'b@example.com']))->assertCreated()->json();
    $new = $this->postJson(route('join.store'), joinPayload(['email' => 'c@example.com']))->assertCreated()->json();

    expect($member)->toBe($new)->and($pending)->toBe($new)
        ->and(json_encode($member))->not->toContain(GENERIC_DUPLICATE);
});

it('explains why Continue is disabled and exposes the step', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)
        ->toMatch('/<button[^>]*data-join-next[^>]*aria-describedby="join-why"/')
        ->toMatch('/<p id="join-why"[^>]*x-text="stepHint\(\)"[^>]*>Please choose at least one place to serve\.<\/p>/')
        ->toMatch('/role="progressbar"[^>]*aria-labelledby="join-step"[^>]*aria-valuemin="1"[^>]*aria-valuemax="3"[^>]*aria-valuenow="1"/')
        ->toMatch('/<h1>Join the Audio Ministry<\/h1>/');
});
