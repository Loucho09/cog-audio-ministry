<?php

use App\Http\Middleware\SetUserLocale;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\DutySwapUpdated;
use App\Notifications\QueuedResetPassword;
use App\Services\AccountSettings;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
});

test('english is the default for a signed-in account', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get('/settings')
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertSee('Used for the app and the emails we send you.');
});

test('picking tagalog switches the member area to tagalog', function (string $role) {
    $user = match ($role) {
        'member' => User::factory()->member($this->branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($this->branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };

    $this->actingAs($user)->patch('/settings', ['locale' => 'tl'])->assertRedirect(route('settings.edit'));

    $this->get('/settings')
        ->assertOk()
        ->assertSee('<html lang="tl">', false)
        ->assertSee(__('settings.language.hint', [], 'tl'))
        ->assertSee('Na-save ang settings.');
})->with(['member', 'branch-admin', 'super-admin']);

test('a tagalog member sees the tagalog dashboard', function () {
    $member = User::factory()->member($this->branch)->create();
    app(AccountSettings::class)->update($member, ['locale' => 'tl']);

    $this->actingAs($member)->get('/dashboard')
        ->assertOk()
        ->assertSee('Ang schedule ko')
        ->assertDontSee('My schedule');
});

test('visitors always get english', function () {
    $this->get('/login')->assertOk()->assertSee('lang="en"', false);
});

test('a missing tagalog line falls back to english', function () {
    app()->setLocale('tl');

    expect(__('terms.board.week_board'))->toBe('Week board')
        ->and(__('terms.home.my_schedule'))->toBe('Ang schedule ko');
});

test('queued emails use the recipient language', function () {
    Notification::fake();
    $tl = User::factory()->member($this->branch)->create();
    app(AccountSettings::class)->update($tl, ['locale' => 'tl']);
    $en = User::factory()->member($this->branch)->create();

    Password::sendResetLink(['email' => $tl->email]);
    Password::sendResetLink(['email' => $en->email]);

    Notification::assertSentTo($tl, QueuedResetPassword::class, fn ($n, $channels, $notifiable, $locale) => $locale === 'tl');
    Notification::assertSentTo($en, QueuedResetPassword::class, fn ($n, $channels, $notifiable, $locale) => $locale === 'en');
});

test('the reset email reads in tagalog for a tagalog account', function () {
    $tl = User::factory()->member($this->branch)->create();
    app(AccountSettings::class)->update($tl, ['locale' => 'tl']);

    app()->setLocale($tl->preferredLocale());
    $html = (string) (new QueuedResetPassword('token'))->toMail($tl)->render();

    expect($html)->toContain('I-reset ang password');
});

test('livewire requests keep the account language', function () {
    expect(Livewire\Livewire::getPersistentMiddleware())->toContain(SetUserLocale::class);
});

test('a queued cover email reaches a tagalog recipient in tagalog', function () {
    [$swap, $duty] = claimedSwap();
    $offerer = $duty->user;
    app(AccountSettings::class)->update($offerer, ['locale' => 'tl']);
    $transport = app('mailer')->getSymfonyTransport();
    $transport->flush();

    $offerer->fresh()->notify(new DutySwapUpdated($swap, DutySwapUpdated::APPROVED));

    $sent = collect($transport->messages())->last()->getOriginalMessage();
    expect($sent->getSubject())->toStartWith('Na-approve ang cover:')
        ->and($sent->getHtmlBody())->toContain('Na-approve ang request mong magpa-cover')
        ->and(app()->getLocale())->toBe('en')
        ->and($offerer->notifications()->get()->firstWhere('data.type', DutySwapUpdated::APPROVED)->data['message'])->toStartWith('Your cover request was approved');
});
