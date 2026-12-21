<?php

use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\TrainingCertificate;
use App\Models\TrainingLesson;
use App\Models\TrainingPracticalConfirmation;
use App\Models\User;
use App\Services\TrainingCertificates;
use Database\Seeders\TrainingContentSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

// Training v2 slice 4: certificate = orientation quiz + every published lesson's questions (server-scored) + the
// practical confirmed in person by an admin. Tests call TrainingCertificates and the member/verify pages.

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Home branch']);
    $this->otherBranch = Branch::factory()->create(['name' => 'Other branch']);
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz', 'email' => 'ana@example.test']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->otherAdmin = User::factory()->branchAdmin($this->otherBranch)->create();
    $this->super = User::factory()->superAdmin()->create();
    $this->certificates = app(TrainingCertificates::class);
});

function passEveryLesson(User $member): void
{
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($member, $key);
    }
}

function finishOnline(User $member): void
{
    passOrientation($member);
    passEveryLesson($member);
}

it('reports each condition in the eligibility matrix', function () {
    $total = count(config('training.lessons'));
    expect($this->certificates->eligibility($this->member))->toBe([
        'orientation_passed' => false, 'lessons_done' => 0, 'lessons_total' => $total, 'quizzes_passed' => 0, 'practical_confirmed' => false, 'ready' => false,
    ]);

    passOrientation($this->member);
    passLesson($this->member, 'mic');
    expect($this->certificates->eligibility($this->member))->toMatchArray(['orientation_passed' => true, 'lessons_done' => 1, 'quizzes_passed' => 1, 'ready' => false]);

    passEveryLesson($this->member);
    expect($this->certificates->eligibility($this->member))->toMatchArray(['quizzes_passed' => $total, 'practical_confirmed' => false, 'ready' => false]);

    $this->certificates->confirmPractical($this->admin, $this->member);
    expect($this->certificates->eligibility($this->member))->toMatchArray(['practical_confirmed' => true, 'ready' => true]);
});

it('issues the certificate when the practical is confirmed last', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member, 'Ran the Sunday service well');

    expect($certificate)->toBeInstanceOf(TrainingCertificate::class)
        ->and($certificate->member_name)->toBe('Ana Cruz')
        ->and($certificate->branch_name)->toBe('Home branch')
        ->and($certificate->lessons_count)->toBe(count(config('training.lessons')))
        ->and($certificate->confirmed_by)->toBe($this->admin->id)
        ->and($certificate->code)->toMatch('/^[0-9A-HJKMNP-TV-Z]{12}$/')
        ->and(TrainingPracticalConfirmation::sole()->note)->toBe('Ran the Sunday service well');
});

it('issues the certificate when the last lesson is passed after the practical', function () {
    passOrientation($this->member);
    $this->certificates->confirmPractical($this->admin, $this->member);
    expect(TrainingCertificate::count())->toBe(0);

    passEveryLesson($this->member);
    expect($this->certificates->certificateFor($this->member))->not->toBeNull();
});

it('issues when the last missing lesson is unpublished, once the member opens the certificate page', function () {
    $this->seed(TrainingContentSeeder::class);
    passOrientation($this->member);
    passLesson($this->member, 'mic');
    $this->certificates->confirmPractical($this->admin, $this->member);
    TrainingLesson::where('key', '!=', 'mic')->update(['published' => false]);
    expect(TrainingCertificate::count())->toBe(0); // nothing passed since, so nothing issued yet

    $this->actingAs($this->member)->get(route('training.certificate'))->assertOk()->assertSee('data-certificate-sheet', false);
    expect(TrainingCertificate::sole()->lessons_count)->toBe(1);
});

it('never issues twice, even when confirmed again', function () {
    finishOnline($this->member);
    $first = $this->certificates->confirmPractical($this->admin, $this->member);
    $again = $this->certificates->confirmPractical($this->super, $this->member, 'second');

    expect($again)->toBeNull()
        ->and($this->certificates->issueIfReady($this->member))->toBeNull()
        ->and(TrainingCertificate::count())->toBe(1)
        ->and(TrainingPracticalConfirmation::sole()->confirmed_by)->toBe($this->admin->id)
        ->and($this->certificates->certificateFor($this->member)->code)->toBe($first->code);
});

it('does not issue with no published lesson', function () {
    $this->seed(TrainingContentSeeder::class);
    passOrientation($this->member);
    TrainingLesson::query()->update(['published' => false]);

    expect($this->certificates->confirmPractical($this->admin, $this->member))->toBeNull()
        ->and($this->certificates->eligibility($this->member)['ready'])->toBeFalse();
});

it('keeps an issued certificate valid after lessons are unpublished or added', function () {
    $this->seed(TrainingContentSeeder::class);
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);
    $count = $certificate->lessons_count;

    TrainingLesson::where('key', 'mic')->update(['published' => false]);
    expect($this->certificates->verify($certificate->code))->toMatchArray(['status' => 'valid', 'lessons_count' => $count]);
});

it('lets a branch-admin confirm only members of their own branch', function () {
    $stranger = User::factory()->member($this->otherBranch)->create();

    $this->certificates->confirmPractical($this->admin, $this->member);
    expect(TrainingPracticalConfirmation::where('user_id', $this->member->id)->exists())->toBeTrue();

    expect(fn () => $this->certificates->confirmPractical($this->admin, $stranger))->toThrow(AuthorizationException::class);
    expect(TrainingPracticalConfirmation::where('user_id', $stranger->id)->exists())->toBeFalse();
});

it('lets the super-admin confirm any branch', function () {
    $stranger = User::factory()->member($this->otherBranch)->create();
    $this->certificates->confirmPractical($this->super, $stranger);

    expect(TrainingPracticalConfirmation::where('user_id', $stranger->id)->exists())->toBeTrue();
});

it('never lets a member confirm, nor an admin confirm themselves', function () {
    $peer = User::factory()->member($this->branch)->create();

    expect(fn () => $this->certificates->confirmPractical($this->member, $peer))->toThrow(AuthorizationException::class);
    expect(fn () => $this->certificates->confirmPractical($this->member, $this->member))->toThrow(AuthorizationException::class);
    expect(fn () => $this->certificates->confirmPractical($this->admin, $this->admin))->toThrow(AuthorizationException::class);
    expect(TrainingPracticalConfirmation::count())->toBe(0);
});

it('never lets a branch-admin confirm another admin, even of the same branch', function () {
    $second = User::factory()->branchAdmin($this->branch)->create();

    expect(fn () => $this->certificates->confirmPractical($second, $this->admin))->toThrow(AuthorizationException::class);
    expect(TrainingPracticalConfirmation::count())->toBe(0);
});

it('never lets the super-admin confirm their own practical', function () {
    expect(fn () => $this->certificates->confirmPractical($this->super, $this->super))->toThrow(AuthorizationException::class);
    expect(TrainingPracticalConfirmation::count())->toBe(0);
});

it('lets the super-admin confirm a branch-admin or another super-admin', function () {
    $otherSuper = User::factory()->superAdmin()->create();
    $this->certificates->confirmPractical($this->super, $this->admin);
    $this->certificates->confirmPractical($this->super, $otherSuper);

    expect(TrainingPracticalConfirmation::pluck('user_id')->all())->toEqualCanonicalizing([$this->admin->id, $otherSuper->id]);
});

it('refuses a note over 300 characters', function () {
    $this->certificates->confirmPractical($this->admin, $this->member, str_repeat('a', 301));
})->throws(ValidationException::class);

it('lets only the super-admin revoke, keeps the row, logs it and never re-issues', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);

    expect(fn () => $this->certificates->revoke($this->admin, $certificate, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->certificates->revoke($this->member, $certificate, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->certificates->revoke($this->super, $certificate, '  '))->toThrow(ValidationException::class);

    $this->certificates->revoke($this->super, $certificate, 'Did not do the practical');
    $certificate->refresh();

    expect($certificate->revoked_at)->not->toBeNull()
        ->and($certificate->revoked_by)->toBe($this->super->id)
        ->and($certificate->revoked_reason)->toBe('Did not do the practical')
        ->and($this->certificates->verify($certificate->code)['status'])->toBe('revoked')
        ->and($this->certificates->issueIfReady($this->member))->toBeNull()
        ->and(TrainingCertificate::count())->toBe(1);

    $event = SecurityEvent::where('action', 'training_certificate.revoked')->sole();
    expect($event->user_id)->toBe($this->member->id)
        ->and($event->actor_id)->toBe($this->super->id)
        ->and(json_encode($event->meta))->not->toContain($certificate->code);
});

it('gives the same not-found answer for unknown and malformed codes', function () {
    expect($this->certificates->verify('ABCDEFGHJKMN'))->toBe(['status' => 'not_found'])
        ->and($this->certificates->verify("'; drop table users; --"))->toBe(['status' => 'not_found'])
        ->and($this->certificates->verify(str_repeat('A', 500)))->toBe(['status' => 'not_found']);
});

it('accepts a typed code with dashes and lower case', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);

    expect($this->certificates->verify(strtolower($certificate->displayCode()))['status'])->toBe('valid');
});

it('never mass assigns certificate or confirmation columns', function () {
    expect((new TrainingCertificate)->getFillable())->toBe([])
        ->and((new TrainingPracticalConfirmation)->getFillable())->toBe([]);
});

// Pages

it('shows the public verify page with the printed fields only, never email or scores', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);

    $response = $this->get(route('certificates.verify', $certificate->code))->assertOk()
        ->assertSee('Valid certificate')
        ->assertSee('Ana Cruz')
        ->assertSee('Home branch')
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertDontSee('ana@example.test')
        ->assertDontSee('You scored');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex');

    $this->certificates->revoke($this->super, $certificate, 'Mistake');
    $this->get(route('certificates.verify', $certificate->code))->assertOk()->assertSee('Revoked certificate');
});

it('answers unknown and malformed codes with the same friendly 404', function () {
    $unknown = $this->get('/verify/ABCDEFGHJKMN')->assertNotFound()->assertSee('Certificate not found');
    $this->get('/verify/a/b/c')->assertNotFound()->assertSee('Certificate not found');
    $bad = $this->get('/verify/'.rawurlencode('<script>x</script>'))->assertNotFound()->assertSee('Certificate not found');

    expect($bad->getContent())->not->toContain('<script>x</script>');
});

it('keeps verify pages out of the sitemap and robots', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->get(route('robots'))->assertSee('Disallow: /verify/');
    $this->get(route('sitemap'))->assertDontSee('/verify/');
});

it('throttles the verify page per IP', function () {
    foreach (range(1, 20) as $try) {
        $this->get('/verify/ABCDEFGHJKMN')->assertNotFound();
    }
    $this->get('/verify/ABCDEFGHJKMN')->assertTooManyRequests();
});

it('shows the member what is still needed', function () {
    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.certificate'))->assertOk()
        ->assertSee('data-certificate-checklist', false)
        ->assertSee('data-certificate-step="orientation" data-done="yes"', false)
        ->assertSee('data-certificate-step="practical" data-done="no"', false)
        ->assertDontSee('data-certificate-sheet', false);
});

it('shows the member their own printable certificate with the honest statement and no email or scores', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);

    $page = $this->actingAs($this->member)->get(route('training.certificate'))->assertOk()
        ->assertSee('data-certificate-sheet', false)
        ->assertSee($certificate->displayCode())
        ->assertSee(route('certificates.verify', $certificate->code))
        ->assertSee('an admin of the ministry confirmed the practical in person')
        ->assertSee('our system does not check it')
        ->assertSee('window.print()', false);
    $sheet = str($page->getContent())->after('data-certificate-sheet')->before('</article>');
    expect((string) $sheet)->not->toContain('ana@example.test')->not->toContain('%'); // no email, no scores
});

it('never shows another member their certificate', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);
    $peer = User::factory()->member($this->branch)->create();

    $this->actingAs($peer)->get(route('training.certificate'))->assertOk()
        ->assertDontSee($certificate->displayCode())
        ->assertDontSee('Ana Cruz')
        ->assertSee('data-certificate-checklist', false);
    $this->actingAs($peer)->get(route('training.certificate').'?user_id='.$this->member->id)->assertDontSee($certificate->displayCode());
});

it('keeps guests and accounts without a ministry role out of the certificate page', function () {
    $this->get(route('training.certificate'))->assertRedirect(route('login'));
    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->actingAs($nobody)->get(route('training.certificate'))->assertForbidden();
});

it('tells a member whose certificate was revoked', function () {
    finishOnline($this->member);
    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);
    $this->certificates->revoke($this->super, $certificate, 'Mistake');

    $this->actingAs($this->member)->get(route('training.certificate'))->assertOk()
        ->assertSee('data-certificate-revoked', false)
        ->assertDontSee('data-certificate-sheet', false)
        ->assertDontSee('Mistake');
});

it('links the certificate from the hub only when ready or issued', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.index'))
        ->assertSee('data-training-certificate="none"', false)
        ->assertDontSee('data-training-certificate-link', false);

    passEveryLesson($this->member);
    $this->actingAs($this->member)->get(route('training.index'))
        ->assertSee('data-training-certificate="ready"', false)
        ->assertSee('data-training-certificate-link', false);

    $this->certificates->confirmPractical($this->admin, $this->member);
    $this->actingAs($this->member)->get(route('training.index'))
        ->assertSee('data-training-certificate="issued"', false)
        ->assertSee(route('training.certificate'));
});

it('links the certificate from the member home only once the questions are done', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('dashboard'))->assertDontSee('data-basic-training-certificate', false);

    passEveryLesson($this->member);
    $this->actingAs($this->member)->get(route('dashboard'))->assertSee('data-basic-training-certificate', false);

    $certificate = $this->certificates->confirmPractical($this->admin, $this->member);
    $this->certificates->revoke($this->super, $certificate, 'Mistake');
    $this->actingAs($this->member)->get(route('dashboard'))->assertDontSee('data-basic-training-certificate', false);
});
