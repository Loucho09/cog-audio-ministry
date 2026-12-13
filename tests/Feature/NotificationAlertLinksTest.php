<?php

use App\Models\Branch;
use App\Models\User;
use App\Notifications\SupplyRunningLow;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function savedAlert(User $user, array $data): string
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\Saved',
        'data' => $data,
    ])->id;
}

it('opens the Supplies page from a supply running low alert, not the admin home', function () {
    $admin = User::factory()->superAdmin()->create();
    $admin->notifyNow(new SupplyRunningLow('AA batteries', 2, 'pcs', 'COG Trece'), ['database']);
    $alert = $admin->notifications()->first();

    $to = $this->actingAs($admin)->post(route('notifications.read', $alert->id))
        ->assertRedirect('/admin/supplies')->headers->get('Location');
    expect($alert->fresh()->read_at)->not->toBeNull();
    $this->get($to)->assertOk();
});

it('opens the right page for alerts already in the bell before this fix', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->post(route('notifications.read', savedAlert($admin, ['type' => 'supply_low', 'message' => 'Low'])))
        ->assertRedirect('/admin/supplies');
    $this->post(route('notifications.read', savedAlert($admin, ['type' => 'quiet_members', 'message' => 'Quiet'])))
        ->assertRedirect('/admin/reports');
    $this->get('/admin/reports')->assertOk();
});

it('keeps a saved link first, and duty alerts still open the dashboard', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->post(route('notifications.read', savedAlert($member, ['type' => 'supply_low', 'url' => '/my-reports'])))
        ->assertRedirect('/my-reports');
    $this->post(route('notifications.read', savedAlert($member, ['type' => 'duty_reminder_day', 'message' => 'Tomorrow'])))
        ->assertRedirect(route('dashboard'));
});
