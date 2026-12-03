<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Services\AdminHome;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/*
 * AdminHome::for is the one place that gathers the admin overview for /dashboard and the /admin home.
 * Scoping comes from AdminOverview; these tests only check the public interface per role.
 */

beforeEach(function () {
    $this->alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo Branch']);
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $this->bravo->id]);
    $this->url = fn (?int $id) => 'home'.($id ? '?branch='.$id : '');
});

it('gives a branch admin their own branch only, with switcher links from the page', function () {
    $admin = User::factory()->branchAdmin($this->alpha)->create();

    $data = app(AdminHome::class)->for($admin, null, $this->url);

    expect($data['branch']->id)->toBe($this->alpha->id)
        ->and($data['counts']->applications)->toBe(2)
        ->and($data['isSuper'])->toBeFalse()
        ->and($data['branches'])->toBeEmpty()
        ->and(($data['homeUrl'])(5))->toBe('home?branch=5');
});

it('refuses a branch admin asking for another branch', function () {
    $admin = User::factory()->branchAdmin($this->alpha)->create();

    app(AdminHome::class)->for($admin, $this->bravo->id, $this->url);
})->throws(AuthorizationException::class);

it('gives the super admin all branches, or one chosen branch', function () {
    $super = User::factory()->superAdmin()->create();
    $home = app(AdminHome::class);

    $all = $home->for($super, null, $this->url);
    $one = $home->for($super, $this->bravo->id, $this->url);

    expect($all['branch'])->toBeNull()
        ->and($all['counts']->applications)->toBe(5)
        ->and($all['branches'])->toHaveCount(2)
        ->and($one['branch']->id)->toBe($this->bravo->id)
        ->and($one['counts']->applications)->toBe(3);
});

it('fails for a branch that does not exist', function () {
    app(AdminHome::class)->for(User::factory()->superAdmin()->create(), 999999, $this->url);
})->throws(ModelNotFoundException::class);

it('refuses a member', function () {
    app(AdminHome::class)->for(User::factory()->member($this->alpha)->create(), null, $this->url);
})->throws(AuthorizationException::class);

it('says good morning, afternoon or evening by the local hour', function (int $hour, string $expected) {
    expect(AdminHome::greeting(now()->toImmutable()->setTime($hour, 0)))->toBe($expected);
})->with([[8, 'Good morning'], [13, 'Good afternoon'], [20, 'Good evening']]);
