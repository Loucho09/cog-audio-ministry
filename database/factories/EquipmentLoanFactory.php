<?php

namespace Database\Factories;

use App\Enums\ReturnCondition;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EquipmentLoan> */
class EquipmentLoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_item_id' => EquipmentItem::factory(),
            // Copied from the item so loan and item always share a branch.
            'branch_id' => fn (array $attrs) => EquipmentItem::query()->find($attrs['equipment_item_id'])->branch_id,
            'user_id' => User::factory(),
            'borrowed_at' => now()->subDay(),
            'due_at' => null,
            'returned_at' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(['returned_at' => null, 'returned_by_id' => null, 'return_condition' => null]);
    }

    public function returned(ReturnCondition $condition = ReturnCondition::Ok): static
    {
        return $this->state(fn (array $attrs) => [
            'borrowed_at' => now()->subDays(3),
            'returned_at' => now()->subDay(),
            'returned_by_id' => $attrs['user_id'],
            'return_condition' => $condition,
        ]);
    }
}
