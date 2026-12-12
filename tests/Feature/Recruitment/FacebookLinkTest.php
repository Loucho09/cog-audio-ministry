<?php

use App\Actions\ApproveJoinApplication;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\FacebookUrl;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->seed(RoleSeeder::class);
});

function fbJoin(array $o = []): array
{
    return array_merge([
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'email' => 'juan@example.com', 'branch_id' => Branch::factory()->create()->id,
        'facebook_url' => 'https://www.facebook.com/juan.test', 'consent' => '1', 'website' => '',
    ], $o);
}

it('cleans up the links people paste', function (string $typed, ?string $stored) {
    expect(FacebookUrl::normalize($typed))->toBe($stored);
})->with([
    ['facebook.com/juan.delacruz', 'https://www.facebook.com/juan.delacruz'],
    ['https://m.facebook.com/juan.delacruz?mibextid=ZbWKwL', 'https://www.facebook.com/juan.delacruz'],
    ['http://web.facebook.com/juan.delacruz/', 'https://www.facebook.com/juan.delacruz'],
    ['fb.com/juan', 'https://www.facebook.com/juan'],
    ['https://www.facebook.com/profile.php?id=100012345678&mibextid=x', 'https://www.facebook.com/profile.php?id=100012345678'],
    ['https://www.facebook.com/share/1AbCdE/', 'https://www.facebook.com/share/1AbCdE'],
    ['https://www.facebook.com/profile.php', null],
    ['https://www.facebook.com/', null],
    ['https://www.facebook.com/login', null],
    ['https://facebook.com.evil.test/juan', null],
    ['https://user@facebook.com/juan', null],
    ['javascript:alert(1)', null],
    ['juan dela cruz', null],
]);

it('requires a Facebook link and stores it cleaned up', function () {
    Notification::fake();

    $this->post('/join', fbJoin(['facebook_url' => '']))->assertSessionHasErrors('facebook_url');
    expect(JoinApplication::count())->toBe(0);

    $this->post('/join', fbJoin(['facebook_url' => 'm.facebook.com/juan.test?ref=bookmarks']))
        ->assertSessionHasNoErrors()->assertRedirect(route('join.thanks'));

    expect(JoinApplication::sole()->facebook_url)->toBe('https://www.facebook.com/juan.test');
});

it('shows the Facebook field on the join form', function () {
    Branch::factory()->create();

    $this->get(route('join.create'))->assertOk()
        ->assertSee('name="facebook_url"', false)
        ->assertSee('Facebook profile link');
});

it('keeps the link on the member account when the application is approved', function () {
    Notification::fake();
    $branch = Branch::factory()->create();
    $admin = User::factory()->superAdmin()->create();
    $application = JoinApplication::factory()->create(['branch_id' => $branch->id, 'facebook_url' => 'https://www.facebook.com/juan.test']);

    $user = app(ApproveJoinApplication::class)->handle($application, $admin);

    expect($user->fresh()->facebook_url)->toBe('https://www.facebook.com/juan.test');
});

it('lets a member save and clear their own link in settings', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($user)->patch(route('settings.facebook.update'), ['facebook_url' => 'facebook.com/new.me'])
        ->assertRedirect(route('settings.edit').'#facebook');
    expect($user->fresh()->facebook_url)->toBe('https://www.facebook.com/new.me');

    $this->actingAs($user)->patch(route('settings.facebook.update'), ['facebook_url' => 'https://example.com/x'])
        ->assertSessionHasErrors('facebook_url', null, 'facebook');
    expect($user->fresh()->facebook_url)->toBe('https://www.facebook.com/new.me');

    $this->actingAs($user)->patch(route('settings.facebook.update'), ['facebook_url' => '']);
    expect($user->fresh()->facebook_url)->toBeNull();
});

it('cannot be set by guests', function () {
    $this->patch(route('settings.facebook.update'), ['facebook_url' => 'facebook.com/x'])->assertRedirect(route('login'));
});
