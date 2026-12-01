<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Database\Factories\EquipmentItemFactory;
use Illuminate\Database\Seeder;

/** Demo gear and loans (local/testing only). Needs demo members. */
class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        if (EquipmentItem::query()->exists()) {
            return;
        }

        $names = [];
        foreach (EquipmentItemFactory::GEAR as $category => $list) {
            foreach ($list as $name) {
                $names[] = [$category, $name];
            }
        }

        foreach (Branch::all() as $branch) {
            $members = User::query()->where('branch_id', $branch->id)->role('member')->orderBy('id')->get();

            // DatabaseSeeder silences model events, so the token is set here explicitly.
            $items = collect(array_slice($names, 0, 10))->map(function (array $gear, int $i) use ($branch) {
                $item = new EquipmentItem([
                    'branch_id' => $branch->id,
                    'name' => $gear[1],
                    'category' => $gear[0],
                    'serial_no' => sprintf('%s-%04d', strtoupper(substr($branch->slug, 0, 3)), $i + 1),
                    'location' => 'Booth cabinet '.['A', 'B'][$i % 2],
                    'status' => EquipmentStatus::Available,
                ]);
                $item->qr_token = EquipmentItem::newToken();
                $item->save();

                return $item;
            })->values();

            // Items 0-2 are out on loan (borrowed), 3-4 have a returned loan, 5 is in maintenance.
            if ($members->isNotEmpty()) {
                foreach ($items->take(3) as $i => $item) {
                    EquipmentLoan::create([
                        'equipment_item_id' => $item->id,
                        'branch_id' => $branch->id,
                        'user_id' => $members[$i % $members->count()]->id,
                        'borrowed_at' => now()->subDays($i + 1),
                        'due_at' => $i === 0 ? now()->addDays(2) : null,
                    ]);
                    $item->update(['status' => EquipmentStatus::Borrowed]);
                }

                foreach ($items->slice(3, 2)->values() as $i => $item) {
                    $borrower = $members[$i % $members->count()];
                    EquipmentLoan::create([
                        'equipment_item_id' => $item->id,
                        'branch_id' => $branch->id,
                        'user_id' => $borrower->id,
                        'borrowed_at' => now()->subDays(6),
                        'returned_at' => now()->subDays(4),
                        'returned_by_id' => $borrower->id,
                        'return_condition' => ReturnCondition::Ok,
                    ]);
                }
            }

            $items->get(5)?->update(['status' => EquipmentStatus::Maintenance, 'notes' => 'Needs a new cable connector.']);
        }
    }
}
