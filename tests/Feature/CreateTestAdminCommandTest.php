<?php

use App\Console\Commands\CreateTestAdmin;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

it('gives an empty test site a super-admin who can sign in, open the admin and open the mixer', function () {
    expect(Artisan::call('ministry:test-admin'))->toBe(0);
    preg_match('/Password: (\S+)/', Artisan::output(), $found);

    $this->post(route('login'), ['email' => CreateTestAdmin::EMAIL, 'password' => $found[1]]);
    $this->assertAuthenticated();
    expect(User::sole()->hasRole('super-admin'))->toBeTrue();
    $this->get('/admin/practice-songs')->assertOk();
    $this->get('/training/simulator')->assertOk();
});

it('refuses a database that already has an account', function () {
    $user = User::factory()->create();

    $this->artisan('ministry:test-admin')->expectsOutputToContain('Nothing was changed')->assertFailed();
    expect(User::pluck('id')->all())->toBe([$user->id]);
});
