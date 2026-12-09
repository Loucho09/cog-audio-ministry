<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // A fully set-up account: confirmed recovery email (AccountSecurity::nextStep is null).
            // Use withoutRecoveryEmail() for the "secure your account" flow.
            'recovery_email' => fake()->unique()->safeEmail(),
            'recovery_email_verified_at' => now(),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /** A confirmed recovery email (pending none). */
    public function withVerifiedRecoveryEmail(?string $email = null): static
    {
        // Factories fill unguarded, so the non-fillable columns are set here safely.
        return $this->state(fn () => [
            'recovery_email' => $email ?? fake()->unique()->safeEmail(),
            'recovery_email_verified_at' => now(),
            'pending_recovery_email' => null,
        ]);
    }

    /** A recovery email waiting for its verify link (no active one yet). */
    public function withPendingRecoveryEmail(?string $email = null): static
    {
        return $this->withoutRecoveryEmail()->state(fn () => [
            'pending_recovery_email' => $email ?? fake()->unique()->safeEmail(),
        ]);
    }

    /** No recovery email at all (a brand-new or pre-feature account). */
    public function withoutRecoveryEmail(): static
    {
        return $this->state(fn () => [
            'recovery_email' => null,
            'recovery_email_verified_at' => null,
            'pending_recovery_email' => null,
            'recovery_email_skipped_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->withRole('super-admin');
    }

    public function branchAdmin(Branch $branch): static
    {
        return $this->withRole('branch-admin', $branch);
    }

    public function member(Branch $branch): static
    {
        return $this->withRole('member', $branch);
    }

    private function withRole(string $role, ?Branch $branch = null): static
    {
        $factory = $this->afterCreating(function (User $user) use ($role) {
            Role::findOrCreate($role, 'web');
            $user->assignRole($role);
        });

        return $branch ? $factory->state(fn () => ['branch_id' => $branch->id]) : $factory;
    }
}
