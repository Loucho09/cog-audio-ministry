<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /** The first seeded COG Dasma address, replaced by the full one from the owner's Google Maps link (2026-12-08). */
    private const OLD_DASMA_ADDRESS = 'Marilag Subdivision, Dasmariñas';

    public function run(): void
    {
        // Marilag is the subdivision where COG Dasma is, not a separate branch.
        // Addresses, coordinates and map links come from the owner's Google Maps links (2026-12-08).
        // TODO: contact numbers and emails pending from the Audio Head. COG Dasma logo image pending (uses the Church of God logo).
        $branches = [
            [
                'name' => 'COG Dasmariñas', 'slug' => 'dasma', 'is_main' => true,
                'facebook_url' => 'https://www.facebook.com/COGAudioDasma',
                'address' => 'Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite',
                'latitude' => '14.3295571', 'longitude' => '120.9408217',
                'map_url' => 'https://maps.app.goo.gl/jUnUeLnz5ohavA9U7',
                'logo_path' => Branch::DEFAULT_LOGO,
            ],
            [
                'name' => 'COG Trece', 'slug' => 'trece', 'is_main' => false,
                'facebook_url' => 'https://www.facebook.com/COGTreceMartires',
                'address' => 'Trece Martires–Indang Rd, Trece Martires City, 4109 Cavite',
                'latitude' => '14.2807427', 'longitude' => '120.8686719',
                'map_url' => 'https://maps.app.goo.gl/4ZhsVWCymt7yMJGw7',
                'logo_path' => 'images/churches/trece.webp',
            ],
            [
                'name' => 'COG Silang', 'slug' => 'silang', 'is_main' => false,
                'facebook_url' => 'https://www.facebook.com/cogsilang',
                'address' => 'Emilio Aguinaldo Hwy, Lucsuhin, Silang, 4118 Cavite',
                'latitude' => '14.2429345', 'longitude' => '120.9738057',
                'map_url' => 'https://maps.app.goo.gl/tEmAFF33bN87je6h6',
                'logo_path' => 'images/churches/silang.webp',
            ],
            [
                'name' => 'COG Jabez', 'slug' => 'jabez', 'is_main' => false,
                'facebook_url' => 'https://www.facebook.com/churchofgodjabez',
                'address' => "Km. 36 Governor's Drive, Brgy. IV, Sampaloc, Dasmariñas, Cavite",
                'latitude' => '14.2974655', 'longitude' => '120.9657564',
                'map_url' => 'https://maps.app.goo.gl/C1wY2PbsqGjdknTM9',
                'logo_path' => 'images/churches/jabez.webp',
            ],
        ];

        $optional = ['facebook_url', 'address', 'latitude', 'longitude', 'map_url', 'logo_path'];

        foreach ($branches as $data) {
            $defaults = array_intersect_key($data, array_flip($optional));
            $data = array_diff_key($data, $defaults);

            $branch = Branch::firstOrNew(['slug' => $data['slug']]);
            $branch->forceFill($data);

            // The old short seeded address is a seed default, not an admin edit: upgrade it.
            if ($branch->address === self::OLD_DASMA_ADDRESS) {
                $branch->address = null;
            }

            // Never overwrite an admin edit: only fill these when they are empty.
            foreach ($defaults as $column => $value) {
                if (blank($branch->{$column})) {
                    $branch->{$column} = $value;
                }
            }
            $branch->save();
        }
    }
}
