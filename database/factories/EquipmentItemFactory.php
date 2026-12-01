<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Branch;
use App\Models\EquipmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EquipmentItem> */
class EquipmentItemFactory extends Factory
{
    /** @var array<string, list<string>> */
    public const GEAR = [
        'Microphone' => ['Shure SM58', 'Shure SM57', 'Sennheiser e835', 'Wireless handheld mic'],
        'Cable' => ['XLR cable 10m', 'XLR cable 5m', 'TRS cable 3m', 'Speakon cable 10m'],
        'IEM' => ['IEM bodypack', 'IEM earphones'],
        'Stand' => ['Boom mic stand', 'Straight mic stand'],
        'DI' => ['Passive DI box', 'Active DI box'],
    ];

    public function definition(): array
    {
        $category = fake()->randomElement(array_keys(self::GEAR));

        return [
            'branch_id' => Branch::factory(),
            'name' => fake()->randomElement(self::GEAR[$category]),
            'category' => $category,
            'serial_no' => fake()->boolean(60) ? strtoupper(fake()->bothify('??-######')) : null,
            'location' => fake()->boolean(70) ? 'Booth cabinet '.fake()->randomElement(['A', 'B', 'C']) : null,
            'status' => EquipmentStatus::Available,
        ];
    }

    public function status(EquipmentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
