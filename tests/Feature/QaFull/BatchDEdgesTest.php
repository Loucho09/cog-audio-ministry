<?php

use App\Actions\ApproveJoinApplication;
use App\Actions\RejectJoinApplication;
use App\Enums\DutyStatus;
use App\Exceptions\JoinApplicationReviewException;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use App\Support\QrLabel;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    foreach (['super-admin', 'branch-admin', 'member'] as $r) {
        Role::findOrCreate($r, 'web');
    }
});

function qaJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => 'juan@example.com', 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

test('join accepts Tagalog and emoji text and stores HTML as text', function () {
    $b = Branch::factory()->create();
    $this->post('/join', qaJoin(['branch_id' => $b->id, 'full_name' => 'Muñoz Peña Niño', 'message' => 'Salamat po 🙏 <script>alert(1)</script>']))
        ->assertSessionHasNoErrors()->assertRedirect(route('join.thanks'));
    $app = JoinApplication::first();
    expect($app->full_name)->toBe('Muñoz Peña Niño')->and($app->message)->toContain('<script>');
});

test('join limits: name 81, age 0 and 121, note 501, non-Facebook link, one-word name', function (array $o, string $field) {
    $this->post('/join', qaJoin($o))->assertSessionHasErrors($field);
    expect(JoinApplication::count())->toBe(0);
})->with([
    'long name' => [['full_name' => str_repeat('a', 40).' '.str_repeat('b', 41)], 'full_name'],
    'one word' => [['full_name' => 'Juan'], 'full_name'],
    'age zero' => [['age' => 0], 'age'],
    'age 121' => [['age' => 121], 'age'],
    'age text' => [['age' => 'abc'], 'age'],
    'long note' => [['message' => str_repeat('x', 501)], 'message'],
    'other site' => [['facebook_url' => 'https://example.com/x'], 'facebook_url'],
    'look-alike host' => [['facebook_url' => 'https://facebook.com.evil.test/x'], 'facebook_url'],
    'no facebook' => [['facebook_url' => ''], 'facebook_url'],
    'js link' => [['facebook_url' => 'javascript:alert(1)'], 'facebook_url'],
    'no consent' => [['consent' => null], 'consent'],
    'array email' => [['email' => ['a@b.c']], 'email'],
    'array name' => [['full_name' => ['a b']], 'full_name'],
]);

test('join survives array and odd inputs without a server error', function () {
    foreach ([['contact_number' => ['1']], ['roles' => 'sound'], ['available_services' => 'x'], ['branch_id' => ['1']], ['experience' => ['some']]] as $o) {
        expect($this->post('/join', qaJoin($o))->status())->toBeIn([302, 422]);
    }
});

test('join double submit saves one application', function () {
    $p = qaJoin();
    $this->post('/join', $p)->assertRedirect(route('join.thanks'));
    // Same thank-you either way (no account hint), but only one application is saved.
    $this->post('/join', $p)->assertRedirect(route('join.thanks'));
    expect(JoinApplication::count())->toBe(1);
});

test('join email is case-insensitive duplicate of a member', function () {
    User::factory()->create(['email' => 'juan@example.com']);
    $this->post('/join', qaJoin(['email' => ' JUAN@Example.COM ']))->assertRedirect(route('join.thanks'));
    expect(JoinApplication::where('email', 'juan@example.com')->exists())->toBeFalse();
});

test('two admins approving the same application: one account, second told kindly', function () {
    Notification::fake();
    $b = Branch::factory()->create();
    $a1 = User::factory()->branchAdmin($b)->create();
    $a2 = User::factory()->branchAdmin($b)->create();
    $app = JoinApplication::factory()->pending()->create(['branch_id' => $b->id, 'email' => 'x@example.test']);
    $stale = JoinApplication::find($app->id);

    app(ApproveJoinApplication::class)->handle($app, $a1);
    expect(fn () => app(ApproveJoinApplication::class)->handle($stale, $a2))->toThrow(JoinApplicationReviewException::class);
    expect(fn () => app(RejectJoinApplication::class)->handle($stale, $a2))->toThrow(JoinApplicationReviewException::class);
    expect(User::where('email', 'x@example.test')->count())->toBe(1)->and($app->fresh()->status)->toBe('approved');
    Notification::assertSentToTimes(User::where('email', 'x@example.test')->first(), WelcomeSetPassword::class, 1);
});

test('rejected application cannot be approved afterwards', function () {
    $b = Branch::factory()->create();
    $a1 = User::factory()->branchAdmin($b)->create();
    $app = JoinApplication::factory()->pending()->create(['branch_id' => $b->id]);
    app(RejectJoinApplication::class)->handle($app, $a1);
    expect(fn () => app(ApproveJoinApplication::class)->handle($app->fresh(), $a1))->toThrow(JoinApplicationReviewException::class);
    expect(User::where('email', $app->email)->exists())->toBeFalse();
});

test('set-password link works once, then is refused; expired after 3 days', function () {
    $user = User::factory()->create();
    $token = Password::broker('invites')->createToken($user);
    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-Password-123', 'password_confirmation' => 'new-Password-123'])->assertSessionHasNoErrors();
    $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'other-Password-123', 'password_confirmation' => 'other-Password-123'])->assertSessionHasErrors('email');

    $user2 = User::factory()->create();
    $t2 = Password::broker('invites')->createToken($user2);
    $this->travel(4)->days();
    $this->post('/reset-password', ['token' => $t2, 'email' => $user2->email, 'password' => 'new-Password-123', 'password_confirmation' => 'new-Password-123'])->assertSessionHasErrors('email');
});

test('login: email is trimmed and case-insensitive; guests hitting logout get a safe answer', function () {
    $u = User::factory()->create(['email' => 'abc@example.com']);
    $this->post('/login', ['email' => ' abc@example.com ', 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
    $this->post('/logout')->assertRedirect();
    expect($this->get('/dashboard')->status())->toBe(302);
});

test('login with array credentials is a validation error, not a 500', function () {
    $this->post('/login', ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors();
});

test('profile: long name, HTML name, upper-case email, duplicate email', function () {
    $u = User::factory()->create();
    $other = User::factory()->create(['email' => 'taken@example.com']);
    $this->actingAs($u)->patch('/profile', ['name' => str_repeat('a', 256), 'email' => $u->email])->assertSessionHasErrors('name');
    $this->actingAs($u)->patch('/profile', ['name' => 'Niño <b>x</b>', 'email' => $u->email])->assertSessionHasNoErrors();
    $this->actingAs($u)->patch('/profile', ['name' => 'N', 'email' => 'TAKEN@example.com', 'current_password' => 'password'])->assertSessionHasErrors('email');
    $this->actingAs($u)->get('/profile')->assertDontSee('<b>x</b>', false);
});

test('settings reject unknown locale and theme, and guests are sent to login', function () {
    $u = User::factory()->create();
    $this->patch('/settings', ['locale' => 'en'])->assertRedirect(route('login'));
    $this->actingAs($u)->patch('/settings', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    $this->actingAs($u)->patch('/settings', ['theme' => 'neon'])->assertSessionHasErrors('theme');
});

test('scanner accepts messy codes and refuses junk without leaking', function () {
    $b = Branch::factory()->create();
    $m = User::factory()->member($b)->create();
    $item = EquipmentItem::factory()->create(['branch_id' => $b->id]);
    $code = app(QrLabel::class)->shortCode($item);
    foreach ([strtolower($code), '  '.$code.'  '] as $c) {
        $this->actingAs($m)->post(route('equipment.scanner.code'), ['code' => $c])->assertRedirect(route('equipment.scan', $item));
    }
    foreach (['<script>', str_repeat('9', 30), 'EQ-', 'EQ-0', '😀'] as $c) {
        $this->actingAs($m)->post(route('equipment.scanner.code'), ['code' => $c])->assertSessionHasErrors('code');
    }
    $this->actingAs($m)->get('/e/not-a-token')->assertNotFound();
});

test('return: bad condition, long note and HTML note are handled', function () {
    $b = Branch::factory()->create();
    $m = User::factory()->member($b)->create();
    $item = EquipmentItem::factory()->create(['branch_id' => $b->id]);
    $this->actingAs($m)->post(route('equipment.borrow', $item))->assertSessionHas('status');
    $this->actingAs($m)->post(route('equipment.borrow', $item))->assertSessionHas('error');
    $this->actingAs($m)->post(route('equipment.return', $item), ['condition' => 'zzz'])->assertSessionHasErrors('condition');
    $this->actingAs($m)->post(route('equipment.return', $item), ['condition' => 'ok', 'note' => str_repeat('x', 501)])->assertSessionHasErrors('note');
    $this->actingAs($m)->post(route('equipment.return', $item), ['condition' => 'ok', 'note' => ['a']])->assertSessionHasErrors('note');
    $this->actingAs($m)->post(route('equipment.return', $item), ['condition' => 'ok', 'note' => '<script>x</script>'])->assertSessionHas('status');
    $this->actingAs($m)->post(route('equipment.return', $item), ['condition' => 'ok'])->assertSessionHas('error');
});

test('labels page handles junk ids with a validation error, not a 500', function () {
    $b = Branch::factory()->create();
    $a = User::factory()->branchAdmin($b)->create();
    $item = EquipmentItem::factory()->create(['branch_id' => $b->id]);
    foreach (['abc', '0', '-1', '1.5', ',,,', ''] as $ids) {
        expect($this->actingAs($a)->get('/admin/equipment/labels?ids='.$ids)->status())->toBeIn([302, 404, 422]);
    }
    $this->actingAs($a)->get('/admin/equipment/labels?ids[]='.$item->id.'&ids[]=zz')->assertSessionHasErrors();
    $this->actingAs($a)->get('/admin/equipment/labels?ids='.$item->id.',99999')->assertOk();
});

test('a form posted without a valid token gets the friendly 419 page, for join and login', function () {
    // Tests skip CSRF when the app environment is "testing"; switch it so the real middleware runs.
    app()['env'] = 'local';

    $join = $this->post('/join', qaJoin());
    $join->assertStatus(419)->assertSee('This page expired. Please refresh and try again.');
    expect(JoinApplication::count())->toBe(0);

    User::factory()->create(['email' => 'abc@example.com']);
    $this->post('/login', ['email' => 'abc@example.com', 'password' => 'password'])->assertStatus(419)->assertSee('This page expired');
    $this->assertGuest();
});

test('reports say "1 duty" and "1 person" in the phone list, not "1 duties"', function () {
    Filament::setCurrentPanel('admin');
    $b = Branch::factory()->create();
    reportDuty($b, DutyStatus::Accepted, User::factory()->member($b)->create(['name' => 'Solo Person']));
    $html = Livewire\Livewire::actingAs(User::factory()->branchAdmin($b)->create())->test(Reports::class)->html();
    expect($html)->toContain('1 duty')->and($html)->toContain('1 person')->and($html)->not->toContain('1 duties')->and($html)->not->toContain('1 people');
});

test('signed-in pages are never stored by the browser, so Back after logout cannot show them', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();
    expect($this->actingAs($user)->get('/dashboard')->headers->get('Cache-Control'))->toContain('no-store');
    expect($this->actingAs($user)->get('/profile')->headers->get('Cache-Control'))->toContain('no-store');
    // Public pages for visitors stay cacheable by default rules.
    auth()->logout();
    expect($this->get('/join')->headers->get('Cache-Control'))->not->toContain('no-store');
});

test('no-store is not forced onto downloads, and an existing no-store is kept', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();
    Route::middleware('web')->get('/qa-download', fn () => response()->streamDownload(fn () => print ('x'), 'a.csv', ['Cache-Control' => 'public, max-age=60']));
    Route::middleware('web')->get('/qa-file', fn () => response()->download(base_path('composer.json'), 'c.json', ['Cache-Control' => 'public, max-age=60']));
    Route::middleware('web')->get('/qa-own', fn () => response('ok')->header('Cache-Control', 'no-store, max-age=0'));

    expect($this->actingAs($user)->get('/qa-download')->headers->get('Cache-Control'))->toContain('public')->not->toContain('no-store');
    expect($this->actingAs($user)->get('/qa-file')->headers->get('Cache-Control'))->toContain('public')->not->toContain('no-store');
    expect($this->actingAs($user)->get('/qa-own')->headers->get('Cache-Control'))->toContain('no-store')->not->toContain('private, no-store');
});

test('the live notification JSON route is no-store for the signed-in user', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();
    expect($this->actingAs($user)->getJson(route('notifications.live'))->headers->get('Cache-Control'))->toContain('no-store');
});

test('a 419 never claims to be publicly cacheable, for a guest or a signed-in user', function () {
    // The CSRF middleware answers before SecurityHeaders runs, so a 419 keeps Laravel's default "no-cache, private".
    app()['env'] = 'local';
    $user = User::factory()->member(Branch::factory()->create())->create();
    $signedIn = $this->actingAs($user)->post('/duties/1/accept');
    expect($signedIn->status())->toBe(419)->and($signedIn->headers->get('Cache-Control'))->toContain('private')->not->toContain('public');
    auth()->logout();
    $guest = $this->post('/login', []);
    expect($guest->status())->toBe(419)->and($guest->headers->get('Cache-Control'))->toContain('private')->not->toContain('no-store');
});

test('array-valued emails share one login bucket and the 6th attempt from the same IP is throttled', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => ['a'], 'password' => 'x'])->assertStatus(302);
    }
    $this->post('/login', ['email' => ['a'], 'password' => 'x'])->assertStatus(429);
    RateLimiter::clear('email:|127.0.0.1');
});
